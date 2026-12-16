<?php

declare(strict_types=1);

namespace App\Modules\Webhooks\Http\Requests;

use App\Modules\Webhooks\Delivery\WebhookEvents;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST /v1/webhooks {url, events[]} */
final class CreateWebhookRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'events' => ['required', 'array', 'list', 'min:1'],
            'events.*' => ['required', 'string', 'distinct', Rule::in(WebhookEvents::SUBSCRIBABLE)],
        ];
    }

    public function url(): string
    {
        return $this->string('url')->toString();
    }

    /** @return list<string> */
    public function events(): array
    {
        return array_values(array_filter($this->array('events'), is_string(...)));
    }
}
