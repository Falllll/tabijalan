<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Contracts;

use RuntimeException;

/** A weather or hazard feed did not answer usefully (timeout, 5xx, unreadable body). */
final class ConditionsUnavailable extends RuntimeException {}
