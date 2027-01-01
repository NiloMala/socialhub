<?php

namespace App\Modules\Campaigns\Http\Controllers;

use App\Modules\Campaigns\Models\TrackingLink;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\RedirectResponse;

/** Público. Conta o clique sem guardar IP, navegador ou cookie. */
class RedirectController
{
    public function __invoke(TenantContext $tenant, string $code): RedirectResponse
    {
        $link = $tenant->withoutTenant(function () use ($code) {
            $link = TrackingLink::where('code', $code)->firstOrFail();
            // HEAD e pré-visualizadores de links não contam como clique.
            if (request()->isMethod('get') && ! preg_match('/bot|crawl|spider|preview|facebookexternalhit|meta-external|^whatsapp\//i', (string) request()->userAgent())) {
                $link->increment('clicks');
            }

            return $link;
        });

        return redirect()->away($link->target_url, 302, ['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }
}
