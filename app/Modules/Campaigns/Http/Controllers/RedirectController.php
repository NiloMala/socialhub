<?php

namespace App\Modules\Campaigns\Http\Controllers;

use App\Modules\Campaigns\Models\TrackingLink;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\IpUtils;

/** Público. Conta o clique sem guardar IP, navegador ou cookie. */
class RedirectController
{
    /**
     * Rede da própria Meta (AS32934, conferida em 2027-01-01). Na publicação ela abre o link várias vezes
     * se passando por celular; ninguém navega de dentro dela.
     */
    private const META_NETWORKS = [
        '31.13.24.0/21', '31.13.64.0/18', '45.64.40.0/22', '57.141.0.0/16', '57.144.0.0/14', '66.220.144.0/20',
        '69.63.176.0/20', '69.171.224.0/19', '74.119.76.0/22', '102.132.96.0/20', '103.4.96.0/22',
        '129.134.0.0/17', '157.240.0.0/17', '157.240.192.0/18', '163.70.128.0/17', '163.77.132.0/23',
        '163.77.136.0/23', '163.77.160.0/20', '173.252.64.0/18', '179.60.192.0/22', '185.60.216.0/22',
        '185.89.216.0/22', '204.15.20.0/22', '2620:0:1c00::/40', '2a03:2880::/32',
    ];

    public function __invoke(TenantContext $tenant, string $code): RedirectResponse
    {
        $link = $tenant->withoutTenant(function () use ($code) {
            $link = TrackingLink::where('code', $code)->firstOrFail();
            // HEAD e pré-visualizadores de links não contam como clique.
            if (request()->isMethod('get') && ! $this->fromMeta() && ! preg_match('/bot|crawl|spider|preview|facebookexternalhit|meta-external|^whatsapp\//i', (string) request()->userAgent())) {
                $link->increment('clicks');
            }

            return $link;
        });

        return redirect()->away($link->target_url, 302, ['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    /** O endereço só é comparado na hora; nada é guardado. */
    private function fromMeta(): bool
    {
        $ip = (string) (request()->header('CF-Connecting-IP') ?: request()->ip());

        return IpUtils::checkIp($ip, self::META_NETWORKS);
    }
}
