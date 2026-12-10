<?php

namespace App\Models;

use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    /** @use HasFactory<ApplicationFactory> */
    use HasFactory;

    protected $table = 'applications';

    protected $fillable = ['code', 'nom', 'prefixe', 'active'];

    protected $attributes = ['active' => true, 'dernier_numero' => 0];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'dernier_numero' => 'integer'];
    }

    /** Les applications sont identifiées par leur code dans les URL. */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** @return HasMany<Categorie, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(Categorie::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
