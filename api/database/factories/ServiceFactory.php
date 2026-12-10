<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Service> */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        $source = fake()->unique()->lexify('service-????');

        return [
            'nom' => ucfirst($source),
            'source' => $source,
            'application_defaut_id' => null,
            'actif' => true,
        ];
    }
}
