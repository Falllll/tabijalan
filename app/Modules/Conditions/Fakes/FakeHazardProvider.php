<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Fakes;

use App\Modules\Conditions\Contracts\ConditionsUnavailable;
use App\Modules\Conditions\Contracts\HazardEvent;
use App\Modules\Conditions\Contracts\HazardProvider;
use Carbon\CarbonImmutable;

/**
 * Offline hazard feed for tests and CONDITIONS_FAKE=true: no events unless a test adds some.
 */
final class FakeHazardProvider implements HazardProvider
{
    public bool $failing = false;

    /** @var list<HazardEvent> */
    public array $events = [];

    public function events(CarbonImmutable $from, CarbonImmutable $to, array $boxes): array
    {
        if ($this->failing) {
            throw new ConditionsUnavailable('Fake hazard feed outage.');
        }

        return array_values(array_filter($this->events, function (HazardEvent $event) use ($boxes): bool {
            foreach ($boxes as $box) {
                if ($box->contains($event->latitude, $event->longitude)) {
                    return true;
                }
            }

            return false;
        }));
    }
}
