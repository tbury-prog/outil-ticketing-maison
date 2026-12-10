<?php

namespace App\Exports;

use App\Models\Ticket;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithFreezePane;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export Excel de la liste (§ 11) : en-tête figé avec filtres automatiques,
 * dates au format français (vraies dates Excel), estimation en nombre.
 */
class TicketsExport implements FromQuery, ShouldAutoSize, WithColumnFormatting, WithEvents, WithFreezePane, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles
{
    /** Colonnes du § 11, dans l'ordre : clé => en-tête. */
    public const COLONNES = [
        'reference' => 'Référence',
        'titre' => 'Titre',
        'application' => 'Application',
        'categorie' => 'Catégorie',
        'sous_categorie' => 'Sous-catégorie',
        'type' => 'Type',
        'priorite' => 'Priorité',
        'estimation' => 'Estimation (h)',
        'statut' => 'Statut',
        'assigne' => 'Assigné',
        'demandeur' => 'Demandeur',
        'source' => 'Source',
        'creation' => 'Créé le',
        'mise_a_jour' => 'Mis à jour le',
        'termine_le' => 'Terminé le',
        'description' => 'Description',
    ];

    /** Toujours exportées, même si elles ne sont pas demandées. */
    private const TOUJOURS = ['reference', 'titre'];

    private const DATES = ['creation', 'mise_a_jour', 'termine_le'];

    /** @var list<string> */
    private array $colonnes;

    /**
     * @param  Builder<Ticket>  $requete  requête déjà filtrée et triée
     * @param  list<string>|null  $colonnes  colonnes demandées (null : toutes)
     */
    public function __construct(private Builder $requete, ?array $colonnes = null)
    {
        $demandees = $colonnes === null ? array_keys(self::COLONNES) : [...self::TOUJOURS, ...$colonnes];
        // Ordre du § 11, quel que soit l'ordre de la demande.
        $this->colonnes = array_values(array_filter(
            array_keys(self::COLONNES),
            fn (string $cle) => in_array($cle, $demandees, true),
        ));
    }

    /** @return Builder<Ticket> */
    public function query(): Builder
    {
        return $this->requete->with(['application', 'categorie.parent', 'assigne', 'typeTicket']);
    }

    /** @return list<string> */
    public function headings(): array
    {
        return array_map(fn (string $cle) => self::COLONNES[$cle], $this->colonnes);
    }

    /**
     * @param  Ticket  $ticket
     * @return list<mixed>
     */
    public function map($ticket): array
    {
        $categorie = $ticket->categorie;
        $valeurs = [
            'reference' => $ticket->reference,
            'titre' => $ticket->titre,
            'application' => $ticket->application->nom,
            'categorie' => $categorie?->parent?->nom ?? $categorie?->nom,
            'sous_categorie' => $categorie?->parent ? $categorie->nom : null,
            'type' => $ticket->typeTicket?->libelle ?? $ticket->type,
            'priorite' => $ticket->priorite->libelle(),
            'estimation' => $ticket->estimation_heures === null ? null : (float) $ticket->estimation_heures,
            'statut' => $ticket->statut->libelle(),
            'assigne' => $ticket->assigne?->nom,
            'demandeur' => $ticket->demandeur_nom,
            'source' => $ticket->source ?? 'Équipe',
            'creation' => $this->date($ticket->created_at),
            'mise_a_jour' => $this->date($ticket->updated_at),
            'termine_le' => $this->date($ticket->termine_le),
            'description' => $ticket->description,
        ];

        return array_map(fn (string $cle) => $valeurs[$cle], $this->colonnes);
    }

    /** @return array<string, string> */
    public function columnFormats(): array
    {
        $formats = [];
        foreach ($this->colonnes as $index => $cle) {
            $lettre = Coordinate::stringFromColumnIndex($index + 1);
            if (in_array($cle, self::DATES, true)) {
                $formats[$lettre] = 'dd/mm/yyyy hh:mm';
            } elseif ($cle === 'estimation') {
                $formats[$lettre] = '0.0';
            }
        }

        return $formats;
    }

    public function freezePane(): string
    {
        return 'A2';
    }

    /** @return array<int, array<string, mixed>> */
    public function styles(Worksheet $feuille): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    /** @return array<class-string, callable> */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $evenement) {
                $feuille = $evenement->sheet->getDelegate();
                $derniere = Coordinate::stringFromColumnIndex(count($this->colonnes));
                $feuille->setAutoFilter('A1:'.$derniere.max(1, $feuille->getHighestRow()));
            },
        ];
    }

    /** Date Excel à l'heure locale (§ 11 : dates au format français). */
    private function date(?CarbonInterface $date): ?float
    {
        if ($date === null) {
            return null;
        }

        return Date::dateTimeToExcel($date->clone()->setTimezone(config('tickets.fuseau'))->toDateTime());
    }
}
