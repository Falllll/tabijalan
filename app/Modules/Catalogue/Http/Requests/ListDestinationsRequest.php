<?php

declare(strict_types=1);

namespace App\Modules\Catalogue\Http\Requests;

use App\Modules\Catalogue\Contracts\Tag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListDestinationsRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'region' => ['sometimes', 'string', 'max:8', Rule::exists('regions', 'code')],
            'tag' => ['sometimes', 'string', Rule::enum(Tag::class)],
            'month' => ['sometimes', 'integer', 'between:1,12'],
        ];
    }

    public function region(): ?string
    {
        return $this->has('region') ? $this->string('region')->toString() : null;
    }

    public function tag(): ?Tag
    {
        return $this->enum('tag', Tag::class);
    }

    public function month(): ?int
    {
        return $this->has('month') ? $this->integer('month') : null;
    }
}
