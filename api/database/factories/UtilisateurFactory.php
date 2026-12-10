<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Utilisateur> */
class UtilisateurFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        $nom = fake()->firstName().' '.fake()->lastName();

        return [
            'nom' => $nom,
            'initiales' => Str::upper(collect(explode(' ', $nom))->map(fn ($m) => Str::substr($m, 0, 1))->take(3)->implode('')),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= 'mot-de-passe',
            'role' => Role::Membre,
            'actif' => true,
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => Role::Admin]);
    }

    public function lecteur(): static
    {
        return $this->state(['role' => Role::Lecteur]);
    }

    public function inactif(): static
    {
        return $this->state(['actif' => false]);
    }
}
