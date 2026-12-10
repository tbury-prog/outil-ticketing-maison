<?php

namespace App\Models;

use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Client de l'API (CRM, Guides…). S'authentifie avec un jeton Sanctum dont
 * les abilities sont les droits (§ 8.2). N'a pas de mot de passe.
 */
class Service extends Authenticatable
{
    /** @use HasFactory<ServiceFactory> */
    use HasApiTokens, HasFactory;

    protected $table = 'services';

    protected $fillable = ['nom', 'source', 'application_defaut_id', 'actif'];

    protected $attributes = ['actif' => true];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    /** @return BelongsTo<Application, $this> */
    public function applicationDefaut(): BelongsTo
    {
        return $this->belongsTo(Application::class, 'application_defaut_id');
    }
}
