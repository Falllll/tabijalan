<?php

declare(strict_types=1);

namespace App\Modules\Conditions\Http\Requests;

use App\Modules\Conditions\Contracts\WeatherProvider;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** GET /v1/conditions?region=JP&from=YYYY-MM-DD&to=YYYY-MM-DD (at most 16 days). */
final class ConditionsRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'region' => ['required', 'string', 'max:8', Rule::exists('regions', 'code')],
            'from' => ['required', 'string', 'date_format:Y-m-d'],
            'to' => ['required', 'string', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if ($this->from()->diffInDays($this->to()) >= WeatherProvider::MAX_FORECAST_DAYS) {
                $validator->errors()->add('to', 'The range may cover at most '.WeatherProvider::MAX_FORECAST_DAYS.' days.');
            }
        }];
    }

    public function region(): string
    {
        return $this->string('region')->toString();
    }

    public function from(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->string('from')->toString(), 'UTC') ?: CarbonImmutable::today('UTC');
    }

    public function to(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->string('to')->toString(), 'UTC') ?: CarbonImmutable::today('UTC');
    }
}
