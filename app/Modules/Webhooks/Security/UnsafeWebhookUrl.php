<?php

declare(strict_types=1);

namespace App\Modules\Webhooks\Security;

use RuntimeException;

final class UnsafeWebhookUrl extends RuntimeException {}
