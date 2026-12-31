<?php

namespace App\Modules\Posts\Services;

use App\Modules\Billing\Services\PlanLimits;
use App\Modules\Brands\Models\Brand;
use App\Modules\Brands\Models\BrandKit;
use App\Modules\Posts\Models\Post;
use App\Modules\Social\Models\SocialAccount;
use Illuminate\Support\Str;

/**
 * Confere o texto contra o kit da marca, para não sair telefone de outra loja,
 * palavra proibida ou conta de outra marca. Só lê texto: não enxerga o que está na imagem.
 */
class KitGuard
{
    private const PHONE = '/(?<![\d\/.-])(?:\+?55[\s.-]?)?\(?\d{2}\)?[\s.-]?(?:9[\s.-]?)?\d{4}[\s.-]?\d{4}(?![\d\/]|[.-]\d)/';

    private const DOMAIN = '/(?<![@\p{L}\p{N}.-])(?:https?:\/\/)?((?:[a-z0-9-]+\.)+(?:com|net|org|online|br|io|app|me|shop|store))(?![\p{L}\p{N}-])/iu';

    private const PRICE = '/R\$\s?\d{1,3}(?:\.\d{3})*(?:,\d{2})?/u';

    /** @return array{errors: list<string>, warnings: list<string>} */
    public function check(Post $post, ?SocialAccount $account, string $text): array
    {
        $errors = [];
        $warnings = [];

        if ($post->brand_id && $account?->brand_id && $post->brand_id !== $account->brand_id) {
            $errors[] = 'Esta conta é de outra marca. Confira a marca da publicação e o destino.';
        }

        // A marca da conta manda: é o perfil onde o texto vai aparecer.
        $brandId = $account?->brand_id ?? $post->brand_id;
        $brand = $brandId ? Brand::withoutGlobalScopes()->where('workspace_id', $post->workspace_id)->whereNull('deleted_at')->find($brandId) : null;

        if (! $brand || $text === '') {
            return ['errors' => $errors, 'warnings' => $warnings];
        }

        $kit = BrandKit::withoutGlobalScopes()->where('brand_id', $brand->id)->first();
        $known = implode("\n", array_filter([$brand->website, $brand->description, $this->flatten($kit)]));
        $plain = $this->plain($text);

        foreach ($kit?->forbidden_words ?? [] as $term) {
            $phones = $this->phones($term);
            $found = $phones !== []
                ? array_intersect($phones, $this->phones($text)) !== []
                : preg_match('/(?<![\p{L}\p{N}])'.preg_quote($this->plain($term), '/').'(?![\p{L}\p{N}])/u', $plain);

            if ($found) {
                $errors[] = "O kit da marca {$brand->name} proíbe: {$term}";
            }
        }

        // Plano básico: só as palavras proibidas.
        if (app(PlanLimits::class)->feature($brand->organization_id, 'kit', 'full') !== 'full') {
            return ['errors' => $errors, 'warnings' => $warnings];
        }

        $phones = $this->phones($known);
        foreach (array_diff($this->phones($text), $phones) as $phone) {
            if ($phones !== []) {
                $errors[] = "O telefone {$phone} não está no kit da marca {$brand->name}.";
            }
        }

        $domains = $this->domains($known);
        foreach ($this->domains($text) as $domain) {
            $ok = array_filter($domains, fn (string $d) => $domain === $d || str_ends_with($domain, '.'.$d));
            if ($domains !== [] && ! $ok) {
                $warnings[] = "O endereço {$domain} não está no kit da marca {$brand->name}.";
            }
        }

        // Tabela de preços: os produtos do kit que têm preço informado.
        $table = [];
        foreach ($kit?->products ?? [] as $product) {
            if (! empty($product['price'])) {
                $table[$product['name']] = $this->prices('R$ '.preg_replace('/^\s*R\$\s?/', '', trim($product['price'])))[0] ?? null;
            }
        }

        $inText = $this->prices($text);
        foreach (array_filter($table) as $name => $price) {
            $named = preg_match('/(?<![\p{L}\p{N}])'.preg_quote($this->plain((string) $name), '/').'(?![\p{L}\p{N}])/u', $plain);

            if ($named && $inText !== [] && ! in_array($price, $inText, true)) {
                $warnings[] = "Na tabela da marca {$brand->name}, {$name} custa R$ {$price}. Confira o preço no texto.";
            }
        }

        $prices = array_merge($this->prices($known), array_values(array_filter($table)));
        foreach (array_diff($this->prices($text), $prices) as $price) {
            if ($prices !== []) {
                $warnings[] = "O preço R$ {$price} não está no kit da marca {$brand->name}.";
            }
        }

        return ['errors' => $errors, 'warnings' => $warnings];
    }

    /** Todo o texto do kit que serve de referência: as palavras proibidas ficam de fora. */
    private function flatten(?BrandKit $kit): string
    {
        if (! $kit) {
            return '';
        }

        $data = array_diff_key($kit->attributesToArray(), array_flip(['id', 'brand_id', 'organization_id', 'forbidden_words', 'logo_media_id', 'reference_media_ids', 'created_at', 'updated_at']));
        $parts = [];
        array_walk_recursive($data, function ($value) use (&$parts) {
            if (is_string($value)) {
                $parts[] = $value;
            }
        });

        return implode("\n", $parts);
    }

    private function plain(string $text): string
    {
        return mb_strtolower(Str::ascii($text));
    }

    /** @return list<string> Só dígitos, sem o 55 do país. */
    private function phones(string $text): array
    {
        preg_match_all(self::PHONE, $text, $matches);

        return array_values(array_unique(array_map(function (string $found) {
            $digits = preg_replace('/\D/', '', $found);

            return strlen($digits) > 11 ? substr($digits, 2) : $digits;
        }, $matches[0])));
    }

    /** @return list<string> */
    private function domains(string $text): array
    {
        preg_match_all(self::DOMAIN, $text, $matches);

        return array_values(array_unique(array_map(fn (string $d) => preg_replace('/^www\./', '', mb_strtolower($d)), $matches[1])));
    }

    /** @return list<string> Valor com centavos, para "R$ 100" e "R$ 100,00" baterem. */
    private function prices(string $text): array
    {
        preg_match_all(self::PRICE, $text, $matches);

        return array_values(array_unique(array_map(function (string $found) {
            $value = trim(preg_replace('/[R$\s]/', '', $found));

            return str_contains($value, ',') ? $value : $value.',00';
        }, $matches[0])));
    }
}
