<?php

namespace App\Http\Requests\Admin;

use App\Enums\EvenementWebhook;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création (POST) et modification (PATCH) d'un webhook. HTTPS exigé, sauf si
 * WEBHOOKS_HTTP_AUTORISE (vrai par défaut en environnement local).
 */
class WebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('administrer');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $creation = $this->isMethod('post');
        $schemas = config('tickets.webhooks_http_autorise') ? 'http,https' : 'https';

        return [
            'url' => [$creation ? 'required' : 'sometimes', 'string', 'max:500', 'url:'.$schemas],
            'evenements' => [$creation ? 'required' : 'sometimes', 'array', 'min:1'],
            'evenements.*' => ['string', 'distinct', Rule::enum(EvenementWebhook::class)],
            'service_id' => ['sometimes', 'nullable', 'integer', Rule::exists('services', 'id')],
            'actif' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'url.url' => config('tickets.webhooks_http_autorise')
                ? 'L\'URL doit commencer par http:// ou https://.'
                : 'L\'URL doit commencer par https://.',
        ];
    }
}
