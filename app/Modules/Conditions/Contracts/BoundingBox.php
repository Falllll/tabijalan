<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

final readonly class BoundingBox
{
    public function __construct(
        public float $south,
        public float $west,
        public float $north,
        public float $east,
    ) {}

    public function contains(float $latitude, float $longitude): bool
    {
        return $latitude >= $this->south && $latitude <= $this->north
            && $longitude >= $this->west && $longitude <= $this->east;
    }

    /** A box around a point, wide enough to hold everything within $km of it. */
    public static function around(float $latitude, float $longitude, float $km): self
    {
        $latDelta = $km / 111.32;
        $cos = max(0.01, cos(deg2rad(min(89.0, abs($latitude) + $latDelta))));
        $lonDelta = $km / (111.32 * $cos);

        return new self($latitude - $latDelta, $longitude - $lonDelta, $latitude + $latDelta, $longitude + $lonDelta);
    }

    public function union(self $other): self
    {
        return new self(min($this->south, $other->south), min($this->west, $other->west), max($this->north, $other->north), max($this->east, $other->east));
    }
}
