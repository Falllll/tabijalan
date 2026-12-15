<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Controllers;

use App\Modules\Catalogue\Http\Resources\RegionResource;
use App\Modules\Catalogue\Models\Region;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class RegionController
{
    public function __invoke(): AnonymousResourceCollection
    {
        return RegionResource::collection(Region::query()->orderBy('code')->get());
    }
}
