<?php

namespace App\Modules\Developers\Services;

use App\Modules\Developers\Jobs\DeliverWebhook;
use App\Modules\Developers\Models\WebhookDelivery;
use App\Modules\Developers\Models\WebhookEndpoint;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Support\Facades\Http;

class Webhooks
{
    public const EVENTS = [
        'account.connected', 'account.disconnected', 'post.created', 'post.approved',
        'post.scheduled', 'post.published', 'post.failed',
        'campaign.created', 'creator.assigned', 'conversion.received',
    ];

    private const BACKOFF = [1 => 60, 2 => 300, 3 => 1800, 4 => 7200, 5 => 43200];

    public function __construct(private readonly TenantContext $tenant, private readonly SafeUrl $urls) {}

    public function emit(string $organizationId, string $event, array $data): void
    {
        $endpoints = $this->tenant->withoutTenant(fn () => WebhookEndpoint::query()
            ->where('organization_id', $organizationId)->where('active', true)->get())
            ->filter(fn (WebhookEndpoint $e) => in_array($event, $e->events, true));

        foreach ($endpoints as $endpoint) {
            $this->queue($endpoint, $event, $data);
        }
    }

    public function queue(WebhookEndpoint $endpoint, string $event, array $data): WebhookDelivery
    {
        $delivery = $this->tenant->withoutTenant(fn () => WebhookDelivery::create([
            'organization_id' => $endpoint->organization_id,
            'webhook_endpoint_id' => $endpoint->id,
            'event' => $event,
            'payload' => ['event' => $event, 'created_at' => now()->toIso8601ZuluString(), 'data' => $data],
            'status' => 'pending',
            'attempts' => 0,
            'next_attempt_at' => now(),
        ]));
        DeliverWebhook::dispatch($delivery->organization_id, $delivery->id)->afterCommit();

        return $delivery;
    }

    /** Requer o TenantContext da organização. */
    public function deliver(string $deliveryId): void
    {
        // Só um worker fica com a entrega.
        $claimed = WebhookDelivery::whereKey($deliveryId)->where('status', 'pending')
            ->where('next_attempt_at', '<=', now())
            ->update(['status' => 'sending', 'updated_at' => now()]);

        if (! $claimed) {
            return;
        }

        $delivery = WebhookDelivery::with('endpoint')->findOrFail($deliveryId);
        $endpoint = $delivery->endpoint;
        $attempts = $delivery->attempts + 1;
        [$code, $error] = [null, null];
        $target = $this->urls->check($endpoint->url);

        if (! $target) {
            $error = 'Endereço não permitido ou não resolvido.';
        } else {
            [$host, $port, $ip] = $target;
            $body = json_encode(['id' => $delivery->id] + $delivery->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $time = now()->timestamp;

            try {
                $response = Http::timeout(10)->connectTimeout(5)
                    ->withOptions([
                        'allow_redirects' => false,
                        'proxy' => '',
                        // Conecta no IP já conferido, contra troca de DNS.
                        'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:".(str_contains($ip, ':') ? "[{$ip}]" : $ip)]],
                    ])
                    ->withHeaders([
                        'X-SocialHub-Event' => $delivery->event,
                        'X-SocialHub-Delivery' => $delivery->id,
                        'X-SocialHub-Signature' => "t={$time},v1=".hash_hmac('sha256', "{$time}.{$body}", $endpoint->secret),
                    ])
                    ->withBody($body, 'application/json')
                    ->post($endpoint->url);
                $code = $response->status();
                $error = $response->successful() ? null : "Resposta HTTP {$code}.";
            } catch (\Throwable) {
                $error = 'Sem resposta do destino.';
            }
        }

        $retry = $error !== null && isset(self::BACKOFF[$attempts]);
        $delivery->update([
            'status' => $error === null ? 'delivered' : ($retry ? 'pending' : 'failed'),
            'attempts' => $attempts,
            'response_code' => $code,
            'error' => $error,
            'next_attempt_at' => $retry ? now()->addSeconds(self::BACKOFF[$attempts]) : null,
            'delivered_at' => $error === null ? now() : null,
        ]);
    }
}
