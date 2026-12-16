<?php

declare(strict_types=1);

namespace App\Shared\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Same rule as AgencyScope, for modules that cannot see Agencies: limits a model with an
 * agency_id column to the current tenant and FAILS CLOSED (no tenant = no rows). Cross-tenant
 * code must opt out with withoutGlobalScope(TenantScope::class) and filter explicitly.
 *
 * @implements Scope<Model>
 */
final class TenantScope implements Scope
{
    /** @param  Builder<covariant Model>  $builder */
    public function apply(Builder $builder, Model $model): void
    {
        $tenant = app(CurrentTenant::class)->id();

        if ($tenant === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->qualifyColumn('agency_id'), $tenant);
    }
}
