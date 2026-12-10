<?php

namespace Database\Factories;

use App\Models\TypeTicket;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TypeTicket> */
class TypeTicketFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->lexify('type_????'),
            'libelle' => fake()->unique()->words(2, true),
            'couleur' => fake()->hexColor(),
            'ordre' => fake()->numberBetween(10, 99),
        ];
    }
}
