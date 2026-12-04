<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * Isolation stricte par company_id sur tous les modèles métier.
 * Principe fail-closed : sans contexte entreprise actif, aucune donnée n'est exposée.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $builder) {
            if (TenantContext::bypassed()) {
                return;
            }

            $companyId = TenantContext::id();
            if ($companyId === null) {
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where($builder->getModel()->getTable() . '.company_id', $companyId);
        });

        static::creating(function (Model $model) {
            if (! empty($model->company_id)) {
                return;
            }

            $companyId = TenantContext::id();
            if ($companyId !== null) {
                $model->company_id = $companyId;

                return;
            }

            if (! TenantContext::bypassed()) {
                throw new RuntimeException(
                    sprintf('Création refusée pour %s : aucune entreprise active dans TenantContext.', static::class)
                );
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
