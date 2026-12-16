<?php

declare(strict_types=1);

namespace App\Modules\Planning\Http\Requests;

use App\Modules\Planning\Enums\PlanStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** PATCH /v1/plans/{id}: status saved|archived and/or externalRef. */
final class UpdatePlanRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'string', Rule::in([PlanStatus::Saved->value, PlanStatus::Archived->value])],
            'externalRef' => ['sometimes', 'nullable', 'string', 'max:64'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $this->exists('status') && ! $this->exists('externalRef')) {
                $validator->errors()->add('status', 'Send status and/or externalRef.');
            }
        }];
    }

    public function status(): ?PlanStatus
    {
        return $this->has('status') ? PlanStatus::from($this->string('status')->toString()) : null;
    }

    public function hasExternalRef(): bool
    {
        return $this->exists('externalRef');
    }

    public function externalRef(): ?string
    {
        $value = $this->input('externalRef');

        return is_string($value) && $value !== '' ? $value : null;
    }
}
