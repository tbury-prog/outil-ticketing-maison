<?php

namespace App\Http\Requests;

use App\Models\Application;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création (POST) et modification (PATCH) d'une application. Le code et le
 * préfixe ne sont pas modifiables : le code sert d'identifiant dans les URL
 * et les filtres, et le préfixe garantit l'unicité des références existantes.
 */
class ApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $application = $this->route('application');

        return $application instanceof Application
            ? $this->user()->can('update', $application)
            : $this->user()->can('create', Application::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('PATCH')) {
            return [
                'code' => ['prohibited'],
                'prefixe' => ['prohibited'],
                'nom' => ['sometimes', 'required', 'string', 'max:100'],
                'active' => ['sometimes', 'boolean'],
            ];
        }

        return [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_]+$/', 'unique:applications,code'],
            'nom' => ['required', 'string', 'max:100'],
            'prefixe' => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9]+$/', 'unique:applications,prefixe'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
