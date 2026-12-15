<?php

declare(strict_types=1);

namespace App\Modules\Agencies\Tenancy;

use App\Modules\Agencies\Models\Agency;
use Illuminate\Contracts\Auth\Factory as AuthFactory;

/**
 * The agency behind the current request: the user authenticated by the "auth:sanctum" middleware.
 */
final readonly class CurrentAgency
{
    public function __construct(private AuthFactory $auth) {}

    public function get(): ?Agency
    {
        $user = $this->auth->guard('sanctum')->user();

        return $user instanceof Agency ? $user : null;
    }
}
