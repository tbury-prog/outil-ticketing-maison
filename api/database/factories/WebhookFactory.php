<?php

namespace Database\Factories;

use App\Enums\EvenementWebhook;
use App\Models\Webhook;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Webhook> */
class WebhookFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_id' => null,
            'url' => 'https://crm.exemple.test/webhooks/tickets',
            'evenements' => array_map(fn (EvenementWebhook $e) => $e->value, EvenementWebhook::cases()),
            'secret' => Webhook::genererSecret(),
            'actif' => true,
        ];
    }
}
