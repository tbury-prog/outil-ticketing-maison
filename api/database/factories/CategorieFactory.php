<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\Categorie;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Categorie> */
class CategorieFactory extends Factory
{
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'parent_id' => null,
            'nom' => ucfirst(fake()->unique()->word()),
            'ordre' => 0,
            'active' => true,
        ];
    }

    public function sousCategorieDe(Categorie $parent): static
    {
        return $this->state(['application_id' => $parent->application_id, 'parent_id' => $parent->id]);
    }
}
