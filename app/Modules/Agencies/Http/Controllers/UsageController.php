<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Http\Controllers;

use App\Modules\Agencies\Tenancy\CurrentAgency;
use App\Modules\Agencies\Usage\UsageReport;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;

final class UsageController
{
    public function __invoke(CurrentAgency $current, UsageReport $report): JsonResponse
    {
        $agency = $current->get() ?? throw new AuthenticationException;

        return new JsonResponse(['data' => $report->for($agency)]);
    }
}
