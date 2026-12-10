<?php

namespace App\Http\Requests;

use App\Enums\PrioriteTicket;
use App\Enums\StatutTicket;
use App\Models\Application;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * POST /tickets. Les champs acceptés dépendent de l'auteur : un service ne
 * peut fixer ni le statut, ni l'assigné, ni l'estimation (ignorés), mais doit
 * fournir le demandeur.
 */
class CreerTicketRequest extends FormRequest
{
    use ValideCategorieDuTicket;

    public function authorize(): bool
    {
        return $this->user()->can('create', Ticket::class);
    }

    private function parService(): bool
    {
        return $this->user() instanceof Service;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $communes = [
            // Code de l'application (ex. CRM). Facultatif pour un service : son application par défaut est alors utilisée.
            'application' => [$this->parService() ? 'nullable' : 'required', 'string', Rule::exists('applications', 'code')->where('active', true)],
            'titre' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:20000'],
            // Code d'un type actif (GET /types).
            'type' => ['required', 'string', Rule::exists('types_ticket', 'code')->where('active', true)],
            'priorite' => ['nullable', Rule::enum(PrioriteTicket::class)],
            'categorie_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('active', true)],
            'demandeur' => [$this->parService() ? 'required' : 'nullable', 'array:id,nom,email'],
            'demandeur.nom' => [$this->parService() ? 'required' : 'nullable', 'string', 'max:150'],
            'demandeur.email' => ['nullable', 'email', 'max:255'],
        ];

        if ($this->parService()) {
            return $communes + [
                // Identifiant de l'utilisateur dans la source (ex. id de l'utilisateur du CRM).
                'demandeur.id' => ['required', 'string', 'max:100'],
            ];
        }

        return $communes + [
            'statut' => ['nullable', Rule::enum(StatutTicket::class)],
            // En heures, par pas de 0,5 (§ 6.4). Vide = « à estimer ».
            'estimation_heures' => ['nullable', 'numeric', 'min:0', 'max:99999.5', 'multiple_of:0.5'],
            'assigne_id' => ['nullable', 'integer', Rule::exists('utilisateurs', 'id')->where('actif', true)],
            // Obligatoire pour créer un ticket directement en « refuse » (§ 6.1).
            'commentaire_refus' => ['nullable', 'required_if:statut,refuse', 'string', 'max:10000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $application = $this->application();
                if ($application === null && ! $validator->errors()->has('application')) {
                    $validator->errors()->add('application', "L'application est obligatoire : ce service n'a pas d'application par défaut.");
                }
                $this->verifierCategorie($validator, $this->integer('categorie_id') ?: null, $application);
            },
        ];
    }

    /** Application du ticket : celle demandée, sinon celle par défaut du service. */
    public function application(): ?Application
    {
        $code = $this->input('application');
        if (is_string($code) && $code !== '') {
            return Application::where('code', $code)->where('active', true)->first();
        }

        $acteur = $this->user();

        return $acteur instanceof Service ? $acteur->applicationDefaut()->where('active', true)->first() : null;
    }

    /** @return array<string, mixed> */
    public function donnees(): array
    {
        return ['application' => $this->application()] + $this->validated();
    }
}
