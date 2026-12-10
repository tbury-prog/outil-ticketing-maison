<?php

namespace App\Models;

use App\Enums\TypeActeur;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Ligne d'historique d'un ticket (§ 6.5). En lecture seule : toute tentative
 * de modification ou de suppression lève une exception. Les lignes ne sont
 * écrites que par App\Services\JournalHistorique.
 */
class Historique extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'historique';

    protected $fillable = [
        'ticket_id', 'auteur_type', 'auteur_id', 'auteur_nom',
        'action', 'champ', 'ancienne_valeur', 'nouvelle_valeur',
    ];

    protected function casts(): array
    {
        return ['auteur_type' => TypeActeur::class];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException("L'historique est en lecture seule."));
        static::deleting(fn () => throw new LogicException("L'historique est en lecture seule."));
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
