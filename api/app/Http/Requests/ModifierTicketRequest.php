<?php

namespace App\Http\Requests;

use App\Enums\PrioriteTicket;
use App\Enums\StatutTicket;
use App\Models\Application;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** PATCH /tickets/{ref} : un ou plusieurs champs. */
class ModifierTicketRequest extends FormRequest
{
    use ValideCategorieDuTicket;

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
            'titre' => ['sometimes', 'required', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string', 'max:20000'],
            // Un type actif, ou le type actuel du ticket même s'il a été désactivé depuis.
            'type' => ['sometimes', 'required', 'string', Rule::exists('types_ticket', 'code')->where(
                fn ($q) => $q->where('active', true)->orWhere('code', $this->ticket()->type)
            )],
            'priorite' => ['sometimes', 'required', Rule::enum(PrioriteTicket::class)],
            'statut' => ['sometimes', 'required', Rule::enum(StatutTicket::class)],
            'estimation_heures' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:99999.5', 'multiple_of:0.5'],
            'application' => ['sometimes', 'required', 'string', Rule::exists('applications', 'code')->where('active', true)],
            'categorie_id' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id')->where('active', true)],
            'assigne_id' => ['sometimes', 'nullable', 'integer', Rule::exists('utilisateurs', 'id')->where('actif', true)],
            // Commentaire public obligatoire lors d'un passage à « refuse » (§ 6.1).
            'commentaire_refus' => [$refusDemande ? 'required' : 'nullable', 'string', 'max:10000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $application = $this->has('application')
                    ? Application::where('code', $this->input('application'))->first()
                    : $this->ticket()->application()->first();
                $categorieId = $this->has('categorie_id') ? ($this->integer('categorie_id') ?: null) : $this->ticket()->categorie_id;

                if ($this->has('application') && ! $this->has('categorie_id') && $categorieId !== null) {
                    $this->verifierCategorieConservee($validator, $categorieId, $application);

                    return;
                }
                $this->verifierCategorie($validator, $categorieId, $application);
            },
        ];
    }

    /** Changement d'application sans changer la catégorie : l'ancienne doit rester valable. */
    private function verifierCategorieConservee(Validator $validator, int $categorieId, ?Application $application): void
    {
        $this->verifierCategorie($validator, $categorieId, $application);
        if ($validator->errors()->has('categorie_id')) {
            $validator->errors()->add('application', "La catégorie actuelle n'appartient pas à cette application : changez aussi la catégorie (ou envoyez categorie_id: null).");
        }
    }

    /** @return array<string, mixed> */
    public function donnees(): array
    {
        $donnees = $this->validated();
        if (isset($donnees['application'])) {
            $donnees['application'] = Application::where('code', $donnees['application'])->firstOrFail();
        }

        return $donnees;
    }
}
