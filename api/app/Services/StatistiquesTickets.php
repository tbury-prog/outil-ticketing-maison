<?php

namespace App\Services;

use App\Enums\StatutTicket;
use App\Models\Application;
use App\Models\Ticket;
use App\Models\TypeTicket;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Indicateurs du tableau de bord (§ 10). Les tickets supprimés sont exclus
 * (suppression logique). Les mois sont ceux du fuseau de l'équipe.
 *
 * Dépendent de la période : le délai moyen et les séries mensuelles.
 * Photographie du moment : tickets ouverts, temps restant, répartition et plus anciens.
 * « Terminés ce mois-ci » porte toujours sur le mois en cours.
 */
class StatistiquesTickets
{
    private const NOMBRE_PLUS_ANCIENS = 5;

    /** @return array<string, mixed> */
    public function calculer(CarbonImmutable $du, CarbonImmutable $au, ?Application $application): array
    {
        $fuseau = config('tickets.fuseau');
        $debut = $du->setTimezone($fuseau)->startOfDay();
        $fin = $au->setTimezone($fuseau)->endOfDay();
        $maintenant = CarbonImmutable::now($fuseau);

        $base = fn (): Builder => Ticket::query()
            ->when($application, fn (Builder $q) => $q->where('application_id', $application->id));
        $ouverts = fn (): Builder => $base()->whereIn('statut', StatutTicket::ouverts());
        $faits = fn (): Builder => $base()->where('statut', StatutTicket::Fait);

        return [
            'periode' => ['du' => $debut->toDateString(), 'au' => $fin->toDateString()],
            'application' => $application?->code,
            'ouverts' => [
                'total' => $ouverts()->count(),
                'a_trier' => $base()->where('statut', StatutTicket::ATrier)->count(),
            ],
            'termines_ce_mois' => [
                'total' => $this->termines($faits(), $maintenant->startOfMonth(), $maintenant),
                'mois_precedent' => $this->termines(
                    $faits(),
                    $maintenant->subMonthNoOverflow()->startOfMonth(),
                    $maintenant->subMonthNoOverflow()->endOfMonth(),
                ),
            ],
            'delai_moyen_jours' => $this->delaiMoyen($faits(), $debut, $fin),
            'temps_restant' => [
                'heures' => round((float) $ouverts()->sum('estimation_heures'), 1),
                'non_estimes' => $ouverts()->whereNull('estimation_heures')->count(),
            ],
            'par_mois' => $this->parMois($base, $faits, $debut, $fin),
            'repartition' => [
                'par_application' => $this->parApplication($ouverts(), $application),
                'par_type' => $this->parType($ouverts()),
            ],
            'plus_anciens' => $this->plusAnciens($ouverts(), $maintenant),
        ];
    }

    /** @param Builder<Ticket> $faits */
    private function termines(Builder $faits, CarbonImmutable $debut, CarbonImmutable $fin): int
    {
        return $faits->whereBetween('termine_le', [$debut->utc(), $fin->utc()])->count();
    }

    /**
     * Moyenne de « termine_le − created_at », en jours (1 décimale), des tickets
     * « fait » terminés pendant la période. Null s'il n'y en a aucun.
     *
     * @param  Builder<Ticket>  $faits
     */
    private function delaiMoyen(Builder $faits, CarbonImmutable $debut, CarbonImmutable $fin): ?float
    {
        $secondes = $faits
            ->whereBetween('termine_le', [$debut->utc(), $fin->utc()])
            ->avg(DB::raw('TIMESTAMPDIFF(SECOND, created_at, termine_le)'));

        return $secondes === null ? null : round((float) $secondes / 86400, 1);
    }

    /**
     * Tickets créés et tickets « fait » terminés, mois par mois (« 2026-07 »).
     * Regroupés en PHP pour compter dans le fuseau de l'équipe.
     *
     * @param  callable(): Builder<Ticket>  $base
     * @param  callable(): Builder<Ticket>  $faits
     * @return list<array{mois: string, crees: int, termines: int}>
     */
    private function parMois(callable $base, callable $faits, CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        $fuseau = $debut->getTimezone();
        $mois = [];
        for ($m = $debut->startOfMonth(); $m <= $fin; $m = $m->addMonthNoOverflow()) {
            $mois[$m->format('Y-m')] = ['mois' => $m->format('Y-m'), 'crees' => 0, 'termines' => 0];
        }

        $dates = fn (Builder $requete, string $colonne) => $requete
            ->whereBetween($colonne, [$debut->utc(), $fin->utc()])
            ->toBase()
            ->pluck($colonne);

        foreach ($dates($base(), 'created_at') as $date) {
            $mois[CarbonImmutable::parse($date, 'UTC')->setTimezone($fuseau)->format('Y-m')]['crees']++;
        }
        foreach ($dates($faits(), 'termine_le') as $date) {
            $mois[CarbonImmutable::parse($date, 'UTC')->setTimezone($fuseau)->format('Y-m')]['termines']++;
        }

        return array_values($mois);
    }

    /**
     * Tickets ouverts par application (applications actives, et toute application
     * qui a encore des tickets ouverts), dans l'ordre de création des applications.
     *
     * @param  Builder<Ticket>  $ouverts
     * @return list<array{code: string, nom: string, total: int}>
     */
    private function parApplication(Builder $ouverts, ?Application $filtre): array
    {
        $totaux = $ouverts->toBase()
            ->selectRaw('application_id, COUNT(*) AS total')
            ->groupBy('application_id')
            ->pluck('total', 'application_id');

        return Application::query()
            ->when($filtre, fn (Builder $q) => $q->whereKey($filtre->id))
            ->where(fn (Builder $q) => $q->where('active', true)->orWhereIn('id', $totaux->keys()))
            ->orderBy('id')
            ->get()
            ->map(fn (Application $a) => ['code' => $a->code, 'nom' => $a->nom, 'total' => (int) ($totaux[$a->id] ?? 0)])
            ->values()
            ->all();
    }

    /**
     * @param  Builder<Ticket>  $ouverts
     *                                    Tous les types actifs (même à 0), et les types désactivés qui ont encore des tickets ouverts.
     * @return list<array{type: string, libelle: string, couleur: string, total: int}>
     */
    private function parType(Builder $ouverts): array
    {
        $totaux = $ouverts->toBase()
            ->selectRaw('type, COUNT(*) AS total')
            ->groupBy('type')
            ->pluck('total', 'type');

        return TypeTicket::query()
            ->where(fn (Builder $q) => $q->where('active', true)->orWhereIn('code', $totaux->keys()))
            ->orderBy('ordre')
            ->orderBy('libelle')
            ->get()
            ->map(fn (TypeTicket $t) => [
                'type' => $t->code,
                'libelle' => $t->libelle,
                'couleur' => $t->couleur,
                'total' => (int) ($totaux[$t->code] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Builder<Ticket>  $ouverts
     * @return list<array{reference: string, titre: string, statut: string, created_at: string, age_jours: int}>
     */
    private function plusAnciens(Builder $ouverts, CarbonImmutable $maintenant): array
    {
        return $ouverts
            ->orderBy('created_at')
            ->orderBy('id')
            ->limit(self::NOMBRE_PLUS_ANCIENS)
            ->get()
            ->map(fn (Ticket $t) => [
                'reference' => $t->reference,
                'titre' => $t->titre,
                'statut' => $t->statut->value,
                'created_at' => $t->created_at->toIso8601ZuluString(),
                'age_jours' => (int) $t->created_at->diffInDays($maintenant, true),
            ])
            ->values()
            ->all();
    }
}
