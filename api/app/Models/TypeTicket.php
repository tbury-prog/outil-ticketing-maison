<?php

namespace App\Models;

use Database\Factories\TypeTicketFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Type de ticket (bug, amélioration…), géré dans l'administration (§ 18.6). */
class TypeTicket extends Model
{
    /** @use HasFactory<TypeTicketFactory> */
    use HasFactory;

    protected $table = 'types_ticket';

    protected $fillable = ['code', 'libelle', 'couleur', 'ordre', 'active'];

    protected $attributes = ['active' => true, 'ordre' => 0];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'ordre' => 'integer'];
    }

    /** Les types sont identifiés par leur code dans les URL et dans l'API. */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'type', 'code');
    }
}
