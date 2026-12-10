<?php

namespace App\Http\Requests;

use App\Enums\StatutTicket;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** PATCH /tickets/{ref}/position : { "statut": "en_test", "position": 2 } */
class DeplacerTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->ticket());
    }

    public function ticket(): Ticket
    {
        return $this->route('ticket');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $refusDemande = $this->input('statut') === StatutTicket::Refuse->value
            && $this->ticket()->statut !== StatutTicket::Refuse;

        return [
            'statut' => ['required', Rule::enum(StatutTicket::class)],
            'position' => ['required', 'integer', 'min:0', 'max:2000000000'],
            'commentaire_refus' => [$refusDemande ? 'required' : 'nullable', 'string', 'max:10000'],
        ];
    }
}
