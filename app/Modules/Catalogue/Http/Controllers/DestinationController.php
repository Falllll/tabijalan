<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Controllers;

use App\Modules\Catalogue\Http\Requests\ListDestinationsRequest;
use App\Modules\Catalogue\Http\Resources\DestinationDetailResource;
use App\Modules\Catalogue\Http\Resources\DestinationResource;
use App\Modules\Catalogue\Models\Destination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class DestinationController
{
    /**
     * 12 destinations in the demo catalogue, so the list is not paginated yet.
     */
    public function index(ListDestinationsRequest $request): AnonymousResourceCollection
    {
        $region = $request->region();
        $tag = $request->tag();
        $month = $request->month();

        $destinations = Destination::query()
            ->with('region')
            ->when($region !== null, fn (Builder $query) => $query->whereHas('region', fn (Builder $q) => $q->where('code', $region)))
            // SQLiteGrammar::compileJsonContains exists (json_each), so this runs in SQL on SQLite and Postgres.
            ->when($tag !== null, fn (Builder $query) => $query->whereJsonContains('tags', $tag?->value))
            ->when($month !== null, fn (Builder $query) => $query->whereJsonContains('best_months', $month))
            ->orderBy('name')
            ->get();

        return DestinationResource::collection($destinations);
    }

    public function show(string $slug): DestinationDetailResource
    {
        $destination = Destination::query()
            ->with(['region', 'airport', 'photo', 'attractions' => fn ($query) => $query->orderBy('name')])
            ->where('slug', $slug)
            ->firstOrFail();

        return new DestinationDetailResource($destination);
    }
}
