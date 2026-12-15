<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Resources;

use App\Modules\Catalogue\Models\Region;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Region */
final class RegionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'currency' => $this->currency->value,
        ];
    }
}
