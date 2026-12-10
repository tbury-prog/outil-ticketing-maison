<?php

namespace App\Services;

use App\Enums\StatutTicket;
use App\Models\Categorie;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filtres et tri de la liste des tickets (§ 8.3). Partagé par GET /tickets et,
 * au lot 3, par l'export Excel (« mêmes filtres que la liste »).
 */
class FiltreTickets
{
    /** Champs triables : nom dans l'API => expression SQL. */
    private const TRIS = [
        'created_at' => 'tickets.created_at',
        'updated_at' => 'tickets.updated_at',
        'termine_le' => 'tickets.termine_le',
        'titre' => 'tickets.titre',
        'type' => 'tickets.type',
        'priorite' => 'tickets.priorite',
        'statut' => 'tickets.statut',
        'estimation_heures' => 'tickets.estimation_heures',
        'position' => 'tickets.position',
    ];

    public const TRI_PAR_DEFAUT = '-created_at';

    /**
     * @param  array<string, mixed>  $filtres  filtres validés par ListerTicketsRequest
     * @return Builder<Ticket>
     */
    public function requete(array $filtres): Builder
    {
        $requete = Ticket::query();

        if (! empty($filtres['application'])) {
            $requete->whereHas('application', fn (Builder $q) => $q->whereIn('code', $filtres['application']));
        }
        if (! empty($filtres['statut'])) {
            $requete->whereIn('statut', $filtres['statut']);
        }
        if (! empty($filtres['ouverts'])) {
            $requete->whereIn('statut', StatutTicket::ouverts());
        }
        if (! empty($filtres['type'])) {
            $requete->whereIn('type', $filtres['type']);
        }
        if (! empty($filtres['priorite'])) {
            $requete->whereIn('priorite', $filtres['priorite']);
        }
        if (isset($filtres['assigne'])) {
            $filtres['assigne'] === 'aucun'
                ? $requete->whereNull('assigne_id')
                : $requete->where('assigne_id', (int) $filtres['assigne']);
        }
        if (isset($filtres['categorie'])) {
            $ids = Categorie::query()
                ->where('id', $filtres['categorie'])
                ->orWhere('parent_id', $filtres['categorie'])
                ->pluck('id');
            $requete->whereIn('categorie_id', $ids);
        }
        if (isset($filtres['q']) && trim($filtres['q']) !== '') {
            $motif = '%'.addcslashes(trim($filtres['q']), '%_\\').'%';
            $requete->where(fn (Builder $q) => $q
                ->where('reference', 'like', $motif)
                ->orWhere('titre', 'like', $motif)
                ->orWhere('description', 'like', $motif));
        }

        $this->trier($requete, $filtres['sort'] ?? self::TRI_PAR_DEFAUT);

        return $requete;
    }

    /**
     * « sort=-priorite,created_at » : un « - » devant un champ = ordre décroissant.
     * Les champs inconnus sont ignorés. « reference » trie par préfixe puis par
     * numéro (CRM-9 avant CRM-10).
     *
     * @param  Builder<Ticket>  $requete
     */
    private function trier(Builder $requete, string $tri): void
    {
        foreach (explode(',', $tri) as $element) {
            $element = trim($element);
            $sens = str_starts_with($element, '-') ? 'desc' : 'asc';
            $champ = ltrim($element, '-');

            if ($champ === 'reference') {
                $requete->orderByRaw("SUBSTRING_INDEX(tickets.reference, '-', 1) {$sens}")
                    ->orderByRaw("CAST(SUBSTRING_INDEX(tickets.reference, '-', -1) AS UNSIGNED) {$sens}");
            } elseif (isset(self::TRIS[$champ])) {
                $requete->orderBy(self::TRIS[$champ], $sens);
            }
        }

        // Ordre stable entre deux pages.
        $requete->orderBy('tickets.id', 'desc');
    }
}
