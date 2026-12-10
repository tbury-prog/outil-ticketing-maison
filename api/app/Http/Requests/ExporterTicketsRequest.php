<?php

namespace App\Http\Requests;

use App\Exports\TicketsExport;
use App\Models\Ticket;

/**
 * GET /export.xlsx (§ 11) : mêmes filtres et même tri que GET /tickets, sans
 * pagination. « colonnes » (facultatif) limite le fichier aux colonnes affichées
 * dans la liste ; la référence et le titre sont toujours présents.
 */
class ExporterTicketsRequest extends ListerTicketsRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('export', Ticket::class);
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $colonnes = $this->query('colonnes');
        if (is_string($colonnes)) {
            $this->merge(['colonnes' => array_values(array_filter(explode(',', $colonnes), fn ($v) => $v !== ''))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $regles = parent::rules();
        unset($regles['page'], $regles['per_page']);

        return $regles + [
            'colonnes' => ['sometimes', 'array'],
            'colonnes.*' => ['string', 'in:'.implode(',', array_keys(TicketsExport::COLONNES))],
        ];
    }

    /** @return list<string>|null */
    public function colonnes(): ?array
    {
        return $this->validated('colonnes');
    }
}
