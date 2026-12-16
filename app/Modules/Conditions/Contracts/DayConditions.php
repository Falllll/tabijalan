<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

final readonly class DayConditions
{
    /** @param  list<ConditionFlag>  $flags */
    public function __construct(
        public string $date,
        public ?WeatherSnapshot $weather,
        /** null = not assessed (a feed has no data for this day) */
        public ?RiskLevel $risk,
        public array $flags,
    ) {}

    /** The highest alert or advisory level among the flags (weather flags excluded). */
    public function highestAlert(): ?ConditionFlag
    {
        $highest = null;
        foreach ($this->flags as $flag) {
            if ($flag->isAlert && $flag->level !== null && ($highest?->level === null || $flag->level->rank() > $highest->level->rank())) {
                $highest = $flag;
            }
        }

        return $highest;
    }

    public function isRainy(): bool
    {
        return $this->weather?->isRainy() ?? false;
    }

    /** @return list<array<string, mixed>> */
    public function flagsArray(): array
    {
        return array_map(fn (ConditionFlag $flag): array => $flag->toArray(), $this->flags);
    }
}
