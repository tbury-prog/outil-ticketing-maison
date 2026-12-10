<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filtres, tri et pagination de GET /tickets (§ 8.3). Les valeurs multiples
 * s'écrivent « statut=a_faire,en_cours » ou « statut[]=a_faire&statut[]=en_cours ».
 */
class ListerTicketsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Ticket::class);
    }

    protected function prepareForValidation(): void
    {
        foreach (['application', 'statut', 'type', 'priorite'] as $filtre) {
            $valeur = $this->query($filtre);
            if (is_string($valeur)) {
                $this->merge([$filtre => array_values(array_filter(explode(',', $valeur), fn ($v) => $v !== ''))]);
            }
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'application' => ['sometimes', 'array'],
            'application.*' => ['string', 'max:20'],
            'statut' => ['sometimes', 'array'],
            'statut.*' => ['string', 'in:a_trier,a_faire,en_cours,en_test,fait,refuse'],
            'type' => ['sometimes', 'array'],
            'type.*' => ['string', 'in:bug,amelioration,nouveaute'],
            'priorite' => ['sometimes', 'array'],
            'priorite.*' => ['string', 'in:basse,normale,haute'],
            // Id d'un utilisateur, ou « aucun » pour les tickets non assignés.
            'assigne' => ['sometimes', 'string', 'regex:/^(\d+|aucun)$/'],
            // Id d'une catégorie : inclut ses sous-catégories.
            'categorie' => ['sometimes', 'integer'],
            'q' => ['sometimes', 'nullable', 'string', 'max:200'],
            'ouverts' => ['sometimes', 'boolean'],
            // Tickets terminés depuis cette date (AAAA-MM-JJ).
            'termine_depuis' => ['sometimes', 'date_format:Y-m-d'],
            'sort' => ['sometimes', 'string', 'max:200'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.config('tickets.pagination.maximum')],
        ];
    }
}
