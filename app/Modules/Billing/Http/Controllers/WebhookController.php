<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Services\BillingService;
use App\Modules\Billing\Services\MercadoPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController
{
    public function mercadopago(Request $request, MercadoPago $gateway, BillingService $billing): JsonResponse
    {
        // O PHP troca o ponto por sublinhado no nome do parâmetro "data.id".
        $id = (string) ($request->query('data_id') ?? $request->input('data.id') ?? '');

        if (! $gateway->validSignature($request->header('x-signature'), $request->header('x-request-id'), $id)) {
            return new JsonResponse(['error' => ['code' => 'invalid_signature', 'message' => 'Assinatura inválida.']], 401);
        }

        // O aviso só diz o que mudou: o estado vem sempre da API.
        if ($id !== '') {
            match ((string) ($request->input('type') ?? $request->query('type'))) {
                'payment' => $billing->applyPayment($gateway->payment($id)),
                'subscription_preapproval' => $billing->applySubscription($gateway->subscription($id)),
                'subscription_authorized_payment' => $billing->applyRecurringCharge($gateway->authorizedPayment($id)),
                default => null,
            };
        }

        return new JsonResponse(['data' => ['received' => true]]);
    }
}
