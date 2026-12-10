<?php

namespace App\Models;

use App\Enums\PrioriteTicket;
use App\Enums\StatutTicket;
use App\Enums\TypeActeur;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Ticket. Identifié publiquement par sa référence (CRM-40) ; l'id interne
 * n'est jamais exposé (§ 6.3).
 */
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'tickets';

    /**
     * Les tickets ne sont créés et modifiés que par les actions dédiées
     * (CreerTicket, ModifierTicket, DeplacerTicket) : tout est assigné
     * explicitement, rien en masse depuis la requête.
     */
    protected $guarded = ['*'];

    protected $attributes = ['priorite' => 'normale', 'position' => 0];

    protected function casts(): array
    {
        return [
            'priorite' => PrioriteTicket::class,
            'statut' => StatutTicket::class,
            'createur_type' => TypeActeur::class,
            'estimation_heures' => 'decimal:1',
            'position' => 'integer',
            'termine_le' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** @return BelongsTo<TypeTicket, $this> */
    public function typeTicket(): BelongsTo
    {
        return $this->belongsTo(TypeTicket::class, 'type', 'code');
    }

    /** @return BelongsTo<Application, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /** @return BelongsTo<Categorie, $this> */
    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class);
    }

    /** @return BelongsTo<Utilisateur, $this> */
    public function assigne(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'assigne_id');
    }

    /** @return HasMany<Commentaire, $this> */
    public function commentaires(): HasMany
    {
        return $this->hasMany(Commentaire::class)->orderBy('created_at')->orderBy('id');
    }

    /** @return HasMany<Commentaire, $this> */
    public function commentairesPublics(): HasMany
    {
        return $this->commentaires()->where('visibilite', 'publique');
    }

    /** @return HasMany<Historique, $this> */
    public function historique(): HasMany
    {
        return $this->hasMany(Historique::class);
    }

    /** @param Builder<Ticket> $query */
    public function scopeOuverts(Builder $query): void
    {
        $query->whereIn('statut', StatutTicket::ouverts());
    }
}
