<?php

namespace App\Modules\Billing\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sem escopo de organização: o webhook chega sem usuário. Filtre por organization_id à mão. */
class BillingPayment extends Model
{
    use HasUlids;

    protected $fillable = ['organization_id', 'plan_id', 'cycle', 'brands', 'amount_cents', 'status', 'provider_id', 'payment_id', 'paid_at'];

    protected function casts(): array
    {
        return ['brands' => 'integer', 'amount_cents' => 'integer', 'paid_at' => 'datetime'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
