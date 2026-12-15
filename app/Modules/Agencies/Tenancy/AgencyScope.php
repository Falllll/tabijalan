<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limits agency-owned models to the authenticated agency. It fails closed: with no
 * authenticated agency (console commands, queued jobs, seeders) the query matches nothing.
 * Code that legitimately works across agencies must say so with
 * withoutGlobalScope(AgencyScope::class).
 *
 * @implements Scope<Model>
 */
final class AgencyScope implements Scope
{
    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $agency = app(CurrentAgency::class)->get();

        if ($agency === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->qualifyColumn('agency_id'), $agency->id);
    }
}
