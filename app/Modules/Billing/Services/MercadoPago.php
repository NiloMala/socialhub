<?php

namespace App\Modules\Billing\Services;

use App\Support\Http\ApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Checkout hospedado: nenhum dado de cartão passa por aqui. */
class MercadoPago
{
    private const API = 'https://api.mercadopago.com';

    public function configured(): bool
    {
        return (bool) config('billing.mercadopago.access_token');
    }

    /** Assinatura mensal sem plano associado; quem paga autoriza no init_point. */
    public function createSubscription(array $body): array
    {
        return $this->read(fn (PendingRequest $http) => $http->post(self::API.'/preapproval', $body));
    }

    public function subscription(string $id): array
    {
        return $this->read(fn (PendingRequest $http) => $http->get(self::API.'/preapproval/'.rawurlencode($id)));
    }

    public function updateSubscription(string $id, array $body): array
    {
        return $this->read(fn (PendingRequest $http) => $http->put(self::API.'/preapproval/'.rawurlencode($id), $body));
    }

    /** Pagamento único (anual): Checkout Pro. */
    public function createPreference(array $body): array
    {
        return $this->read(fn (PendingRequest $http) => $http->post(self::API.'/checkout/preferences', $body));
    }

    public function payment(string $id): array
    {
        return $this->read(fn (PendingRequest $http) => $http->get(self::API.'/v1/payments/'.rawurlencode($id)));
    }

    public function authorizedPayment(string $id): array
    {
        return $this->read(fn (PendingRequest $http) => $http->get(self::API.'/authorized_payments/'.rawurlencode($id)));
    }

    /**
     * Assinatura do webhook, como no SDK oficial: HMAC-SHA256 em hexadecimal de
     * "id:{data.id minúsculo};request-id:{x-request-id};ts:{ts};", omitindo o que não vier.
     */
    public function validSignature(?string $header, ?string $requestId, ?string $dataId): bool
    {
        $secret = (string) config('billing.mercadopago.webhook_secret');
        $parts = [];

        foreach (explode(',', (string) $header) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $parts[strtolower(trim($key))] = trim($value);
        }

        if ($secret === '' || empty($parts['ts']) || empty($parts['v1'])) {
            return false;
        }

        $manifest = ($dataId ? 'id:'.strtolower($dataId).';' : '')
            .($requestId ? "request-id:{$requestId};" : '')
            ."ts:{$parts['ts']};";

        return hash_equals(hash_hmac('sha256', $manifest, $secret), $parts['v1']);
    }

    private function read(callable $call): array
    {
        try {
            /** @var Response $response */
            $response = $call(Http::withToken((string) config('billing.mercadopago.access_token'))->acceptJson()->timeout(30));
        } catch (ConnectionException) {
            throw new ApiException('payment_unavailable', 'Não foi possível falar com o Mercado Pago. Tente de novo.', 502);
        }

        if ($response->failed()) {
            // Sem o corpo: ele pode trazer dados do pagador.
            Log::warning('mercadopago.failed', ['status' => $response->status(), 'error' => $response->json('message')]);
            throw new ApiException('payment_unavailable', 'O Mercado Pago recusou o pedido. Confira os dados e tente de novo.', 502);
        }

        return (array) $response->json();
    }
}
