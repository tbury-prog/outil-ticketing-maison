<?php

namespace App\Models;

use App\Enums\TypeActeur;
use App\Enums\Visibilite;
use Database\Factories\CommentaireFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Commentaire d'un ticket : non modifiable en V1, supprimable par un admin (§ 6.6). */
class Commentaire extends Model
{
    /** @use HasFactory<CommentaireFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'commentaires';

    protected $fillable = ['auteur_type', 'auteur_id', 'auteur_nom', 'texte', 'visibilite'];

    protected $attributes = ['visibilite' => 'interne'];

    /** Ajouter un commentaire met à jour la date de modification du ticket. */
    protected $touches = ['ticket'];

    protected function casts(): array
    {
        return [
            'auteur_type' => TypeActeur::class,
            'visibilite' => Visibilite::class,
        ];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function estPublic(): bool
    {
        return $this->visibilite === Visibilite::Publique;
    }
}
