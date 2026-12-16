<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Tenancy;

use App\Shared\Tenancy\CurrentTenant;

/** The Shared tenant contract, answered by the authenticated agency. */
final readonly class AgencyTenant implements CurrentTenant
{
    public function __construct(private CurrentAgency $agency) {}

    public function id(): ?string
    {
        return $this->agency->get()?->id;
    }
}
