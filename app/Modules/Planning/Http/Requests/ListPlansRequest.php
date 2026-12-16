<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Requests;

use App\Modules\Planning\Enums\PlanStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** GET /v1/plans?status=&startFrom=&startTo=&externalRef=&limit=&cursor= */
final class ListPlansRequest extends FormRequest
{
    public const int DEFAULT_LIMIT = 25;

    public const int MAX_LIMIT = 100;

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'string', Rule::enum(PlanStatus::class)],
            'startFrom' => ['sometimes', 'string', 'date_format:Y-m-d'],
            'startTo' => ['sometimes', 'string', 'date_format:Y-m-d', 'after_or_equal:startFrom'],
            'externalRef' => ['sometimes', 'string', 'max:64'],
            'limit' => ['sometimes', 'integer', 'between:1,'.self::MAX_LIMIT],
            'cursor' => ['sometimes', 'string', 'max:512'],
        ];
    }

    public function limit(): int
    {
        return $this->has('limit') ? $this->integer('limit') : self::DEFAULT_LIMIT;
    }

    public function filter(string $key): ?string
    {
        $value = $this->query($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
