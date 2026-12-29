<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    use HasUlids;

    /** Plano aplicado a organizações sem assinatura. */
    public const DEFAULT = 'free';

    public const LIMITS = [
        'workspaces', 'brands', 'social_accounts', 'members', 'posts_per_month',
        'storage_mb', 'ai_generations', 'api_keys',
    ];

    protected $fillable = ['slug', 'name', 'description', 'price_cents', 'currency', 'limits', 'public', 'position'];

    protected function casts(): array
    {
        return ['limits' => 'array', 'public' => 'boolean', 'price_cents' => 'integer'];
    }

    public function present(): array
    {
        return [
            'id' => $this->id, 'slug' => $this->slug, 'name' => $this->name, 'description' => $this->description,
            'price_cents' => $this->price_cents, 'currency' => $this->currency, 'public' => $this->public,
            'position' => $this->position,
            // null = sem limite próprio do plano.
            'limits' => array_replace(array_fill_keys(self::LIMITS, null), $this->limits),
        ];
    }
}
