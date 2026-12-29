<?php

namespace App\Modules\Billing\Models;

use App\Modules\Tenancy\Support\BelongsToOrganization;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use BelongsToOrganization, HasUlids;

    public const STATUSES = ['trialing', 'active', 'past_due', 'canceled'];

    protected $fillable = ['organization_id', 'plan_id', 'status', 'trial_ends_at', 'current_period_end', 'grace_ends_at'];

    protected function casts(): array
    {
        return ['trial_ends_at' => 'datetime', 'current_period_end' => 'datetime', 'grace_ends_at' => 'datetime'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /** Bloqueada: não cria nem publica. A leitura dos dados continua liberada. */
    public function blocked(): bool
    {
        return match ($this->status) {
            'trialing' => (bool) $this->trial_ends_at?->isPast(),
            'past_due' => ! $this->grace_ends_at || $this->grace_ends_at->isPast(),
            'canceled' => ! $this->current_period_end || $this->current_period_end->isPast(),
            default => false,
        };
    }

    public function present(): array
    {
        return [
            'status' => $this->status,
            'blocked' => $this->blocked(),
            'trial_ends_at' => $this->trial_ends_at?->toIso8601ZuluString(),
            'current_period_end' => $this->current_period_end?->toIso8601ZuluString(),
            'grace_ends_at' => $this->grace_ends_at?->toIso8601ZuluString(),
        ];
    }
}
