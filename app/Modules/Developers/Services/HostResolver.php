<?php

namespace App\Modules\Developers\Services;

class HostResolver
{
    /** @return list<string> */
    public function resolve(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        $v6 = @dns_get_record($host, DNS_AAAA) ?: [];

        return [...(gethostbynamel($host) ?: []), ...array_column($v6, 'ipv6')];
    }
}
