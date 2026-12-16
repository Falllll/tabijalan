<?php

declare(strict_types=1);

namespace App\Shared\Tenancy;

/**
 * The tenant (agency) behind the current request. Lives in Shared so modules that may not see
 * the Agencies module (Webhooks) can still scope their data; Agencies binds the implementation.
 */
interface CurrentTenant
{
    /** null outside an authenticated request (console, queue, scheduler) */
    public function id(): ?string;
}
