<?php

namespace App\Modules\Campaigns\Http\Controllers;

use App\Modules\Campaigns\Models\Conversion;
use App\Modules\Campaigns\Models\Creator;
use App\Modules\Campaigns\Models\TrackingLink;
use App\Modules\Campaigns\Services\Present;
use App\Modules\Developers\Services\Webhooks;
use App\Modules\Tenancy\Support\TenantContext;
use App\Support\Audit\Audit;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Atribuição: pelo código do link rastreável ou pelo cupom informado na venda.
 * external_id (número do pedido) é único por organização: reenviar não duplica.
 */
class ConversionController
{
    public function __construct(private readonly TenantContext $tenant, private readonly Webhooks $webhooks) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'external_id' => ['required', 'string', 'max:100'],
            'amount_cents' => ['required', 'integer', 'min:0'],
            'code' => ['required_without:coupon', 'nullable', 'string', 'max:12'],
            'coupon' => ['required_without:code', 'nullable', 'string', 'max:40'],
            'occurred_at' => ['nullable', 'date', 'before_or_equal:now'],
        ]);

        $existing = Conversion::where('external_id', $data['external_id'])->first();
        if ($existing) {
            abort_unless($existing->workspace_id === $this->tenant->workspace()->id, 409);

            return new JsonResponse(['data' => Present::model($existing), 'duplicate' => true]);
        }

        // Venda é atribuída a campanha; links de publicação só contam cliques.
        $links = TrackingLink::where('workspace_id', $this->tenant->workspace()->id)->whereNotNull('campaign_id')
            ->when(
                $data['code'] ?? null,
                fn ($q, $code) => $q->where('code', $code),
                fn ($q) => $q->whereRaw('lower(coupon) = ?', [mb_strtolower($data['coupon'])]),
            )->limit(2)->get();

        if ($links->count() !== 1) {
            throw ValidationException::withMessages([isset($data['code']) ? 'code' : 'coupon' => [
                $links->isEmpty() ? 'Link ou cupom não encontrado.' : 'Cupom usado em mais de um link. Informe o código do link.',
            ]]);
        }

        $link = $links->first();
        $creator = $link->creator_id ? Creator::find($link->creator_id) : null;
        $amount = (int) $data['amount_cents'];
        $commission = match ($creator?->commission_type) {
            'percent' => (int) round($amount * $creator->commission_value / 10000),
            'fixed' => $creator->commission_value,
            default => 0,
        };

        try {
            $conversion = Conversion::create([
                'workspace_id' => $link->workspace_id, 'campaign_id' => $link->campaign_id,
                'creator_id' => $link->creator_id, 'tracking_link_id' => $link->id,
                'external_id' => $data['external_id'], 'amount_cents' => $amount, 'commission_cents' => $commission,
                'occurred_at' => isset($data['occurred_at']) ? Carbon::parse($data['occurred_at'])->utc() : now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            return new JsonResponse(['data' => Present::model(
                Conversion::where('external_id', $data['external_id'])->firstOrFail()
            ), 'duplicate' => true]);
        }

        Audit::record('conversion.recorded', $request->user()->id, $conversion->organization_id, $conversion);
        $this->webhooks->emit($conversion->organization_id, 'conversion.received', [
            'conversion_id' => $conversion->id, 'campaign_id' => $conversion->campaign_id,
        ]);

        return new JsonResponse(['data' => Present::model($conversion), 'duplicate' => false], 201);
    }
}
