<?php

namespace App\Modules\Developers\Http\Controllers;

use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Developers\Models\WebhookDelivery;
use App\Modules\Developers\Models\WebhookEndpoint;
use App\Modules\Developers\Services\SafeUrl;
use App\Modules\Developers\Services\Webhooks;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use App\Support\Http\ApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WebhookController
{
    public function __construct(private readonly Webhooks $webhooks, private readonly SafeUrl $urls) {}

    public function index(): JsonResponse
    {
        return new JsonResponse([
            'data' => WebhookEndpoint::query()->orderByDesc('id')->get()->map($this->present(...)),
            'events' => Webhooks::EVENTS,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        if (WebhookEndpoint::query()->count() >= 10) {
            throw new ApiException('webhook_limit', 'O limite é de 10 webhooks por organização.', 422);
        }

        if (! app(PlanLimits::class)->feature(app(TenantContext::class)->organization()->id, 'webhooks')) {
            throw new ApiException('plan_feature_unavailable', 'Webhooks fazem parte do plano Agência.', 422);
        }

        $secret = 'whsec_'.Str::random(40);
        $endpoint = WebhookEndpoint::create($this->validated($request, creating: true) + ['secret' => $secret, 'active' => true]);
        Audit::record('webhook.created', $request->user()->id, $endpoint->organization_id, $endpoint);

        return new JsonResponse(['data' => $this->present($endpoint) + ['secret' => $secret]], 201);
    }

    public function update(Request $request, string $webhook): JsonResponse
    {
        $endpoint = WebhookEndpoint::query()->findOrFail($webhook);
        $endpoint->update($this->validated($request, creating: false));
        Audit::record('webhook.updated', $request->user()->id, $endpoint->organization_id, $endpoint);

        return new JsonResponse(['data' => $this->present($endpoint)]);
    }

    public function destroy(Request $request, string $webhook): Response
    {
        $endpoint = WebhookEndpoint::query()->findOrFail($webhook);
        $endpoint->delete();
        Audit::record('webhook.deleted', $request->user()->id, $endpoint->organization_id, $endpoint);

        return response()->noContent();
    }

    public function test(string $webhook): JsonResponse
    {
        $endpoint = WebhookEndpoint::query()->findOrFail($webhook);
        $delivery = $this->webhooks->queue($endpoint, 'webhook.test', ['message' => 'Teste do SocialHub']);

        return new JsonResponse(['data' => $this->presentDelivery($delivery->refresh())], 202);
    }

    public function deliveries(string $webhook): JsonResponse
    {
        $endpoint = WebhookEndpoint::query()->findOrFail($webhook);

        return new JsonResponse(['data' => WebhookDelivery::query()->where('webhook_endpoint_id', $endpoint->id)
            ->orderByDesc('id')->limit(100)->get()->map($this->presentDelivery(...))]);
    }

    public function resend(string $delivery): JsonResponse
    {
        $model = WebhookDelivery::with('endpoint')->findOrFail($delivery);
        $copy = $this->webhooks->queue($model->endpoint, $model->event, $model->payload['data'] ?? []);

        return new JsonResponse(['data' => $this->presentDelivery($copy->refresh())], 202);
    }

    private function validated(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';
        $data = $request->validate([
            'url' => [$required, 'string', 'max:500', 'url:https'],
            'events' => [$required, 'array', 'list', 'min:1'],
            'events.*' => ['string', 'distinct', Rule::in(Webhooks::EVENTS)],
            'active' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['url']) && ! $this->urls->check($data['url'])) {
            throw ValidationException::withMessages(['url' => ['Use um endereço HTTPS público (porta 443 ou 8443).']]);
        }

        return $data;
    }

    private function present(WebhookEndpoint $endpoint): array
    {
        return [
            'id' => $endpoint->id, 'url' => $endpoint->url, 'events' => $endpoint->events,
            'active' => $endpoint->active, 'created_at' => $endpoint->created_at->toIso8601ZuluString(),
        ];
    }

    private function presentDelivery(WebhookDelivery $d): array
    {
        return [
            'id' => $d->id, 'event' => $d->event, 'status' => $d->status, 'attempts' => $d->attempts,
            'response_code' => $d->response_code, 'error' => $d->error,
            'created_at' => $d->created_at->toIso8601ZuluString(),
            'next_attempt_at' => $d->next_attempt_at?->toIso8601ZuluString(),
            'delivered_at' => $d->delivered_at?->toIso8601ZuluString(),
        ];
    }
}
