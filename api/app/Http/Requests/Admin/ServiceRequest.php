<?php

namespace App\Http\Requests\Admin;

use App\Models\Application;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création (POST) et modification (PATCH) d'un service client de l'API. La
 * source n'est pas modifiable : elle est recopiée dans les tickets et sert
 * aux routes /demandeurs/{source}/…
 */
class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('administrer');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $creation = $this->isMethod('post');

        return [
            'nom' => [$creation ? 'required' : 'sometimes', 'string', 'max:100'],
            'source' => $creation
                ? ['required', 'string', 'max:50', 'regex:/^[a-z0-9][a-z0-9_-]*$/', Rule::unique('services', 'source')]
                : ['prohibited'],
            'application_defaut' => ['sometimes', 'nullable', 'string', Rule::exists('applications', 'code')],
            'actif' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'source.regex' => 'La source ne contient que des minuscules, des chiffres, « - » et « _ ».',
            'source.prohibited' => 'La source d\'un service n\'est pas modifiable.',
        ];
    }

    /** @return array<string, mixed> champs du modèle */
    public function donnees(): array
    {
        $donnees = collect($this->validated())->except('application_defaut')->all();
        if ($this->has('application_defaut')) {
            $code = $this->validated('application_defaut');
            $donnees['application_defaut_id'] = $code ? Application::where('code', $code)->value('id') : null;
        }

        return $donnees;
    }
}
