<?php

namespace App\Modules\Posts\Services;

use App\Modules\Developers\Services\SafeUrl;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Avisa sobre link quebrado antes de publicar. Só visita endereços HTTPS públicos e não segue redirecionamentos. */
class LinkChecker
{
    private const URL = '/https:\/\/[^\s<>"\'()\[\]{}]+/i';

    private const LIMIT = 5;

    public function __construct(private readonly SafeUrl $safe) {}

    /**
     * @param  list<string>  $texts
     * @return list<string> um aviso por link que não abriu
     */
    public function warnings(array $texts): array
    {
        preg_match_all(self::URL, implode("\n", $texts), $matches);
        $urls = array_slice(array_values(array_unique(array_map(fn (string $url) => rtrim($url, '.,;:!?'), $matches[0]))), 0, self::LIMIT);

        return array_values(array_filter(array_map(
            fn (string $url) => Cache::remember('link-check:'.hash('sha256', $url), 600, fn () => $this->problem($url)),
            $urls,
        )));
    }

    /** Texto vazio quando o link está bom (o cache não guarda null). */
    private function problem(string $url): string
    {
        $broken = "O link {$url} não abriu. Confira antes de publicar.";
        $target = $this->safe->check($url);

        if (! $target) {
            return $broken;
        }

        [$host, $port, $ip] = $target;

        try {
            // O IP conferido é o mesmo que será acessado. Sem "stream": ele troca de motor e ignora essa trava.
            $request = fn () => Http::withOptions([
                'allow_redirects' => false,
                'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]],
            ])->withUserAgent('SocialHubAI-LinkCheck/1.0')->connectTimeout(3)->timeout(5);

            $status = $request()->head($url)->status();

            // Há sites que não respondem bem ao HEAD: confirma pedindo só o começo da página.
            if ($status >= 400) {
                $status = $request()->withHeaders(['Range' => 'bytes=0-2047'])->get($url)->status();
            }
        } catch (Throwable) {
            return $broken;
        }

        // 401, 403 e 429 costumam ser só bloqueio a robôs.
        return in_array($status, [404, 410], true) || $status >= 500 ? $broken : '';
    }
}
