<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UtilisateurFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Membre de l'équipe (admin, membre ou lecteur). Se connecte à l'interface
 * équipe par session (Sanctum SPA).
 */
class Utilisateur extends Authenticatable
{
    /** @use HasFactory<UtilisateurFactory> */
    use HasFactory;

    protected $table = 'utilisateurs';

    protected $fillable = ['nom', 'initiales', 'email', 'password', 'role', 'actif'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['actif' => true];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'actif' => 'boolean',
        ];
    }

    public function estAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function estLecteur(): bool
    {
        return $this->role === Role::Lecteur;
    }
}
