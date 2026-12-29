<?php

namespace App\Modules\Tenancy\Support;

use App\Modules\Tenancy\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Isola o model por organização. Sem contexto ativo a consulta falha,
 * em vez de devolver dados de todas as organizações.
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope('organization', function (Builder $query): void {
            $context = app(TenantContext::class);

            if ($context->isBypassed()) {
                return;
            }

            $query->where(
                $query->getModel()->qualifyColumn('organization_id'),
                $context->organization()->getKey(),
            );
        });

        static::creating(function ($model): void {
            $context = app(TenantContext::class);

            if ($context->isBypassed()) {
                return;
            }

            $model->organization_id ??= $context->organization()->getKey();

            if ($model->organization_id !== $context->organization()->getKey()) {
                throw new LogicException('Tentativa de gravar em outra organização.');
            }
        });

        static::updating(function ($model): void {
            if ($model->isDirty('organization_id')) {
                throw new LogicException('organization_id não pode ser alterado.');
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
