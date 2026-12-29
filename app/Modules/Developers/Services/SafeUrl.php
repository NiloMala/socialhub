<?php

namespace App\Modules\Developers\Services;

/** Proteção contra SSRF: só HTTPS para endereços públicos. */
class SafeUrl
{
    public function __construct(private readonly HostResolver $resolver) {}

    /** Devolve [host, porta, ip] ou null se o destino não for permitido. */
    public function check(string $url): ?array
    {
        $parts = parse_url($url);
        $port = $parts['port'] ?? 443;

        if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])
            || isset($parts['user']) || isset($parts['pass']) || ! in_array($port, [443, 8443], true)) {
            return null;
        }

        $host = trim($parts['host'], '[]');
        $ips = $this->resolver->resolve($host);

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE | FILTER_FLAG_GLOBAL_RANGE)) {
                return null;
            }
        }

        return $ips === [] ? null : [$host, $port, $ips[0]];
    }
}
