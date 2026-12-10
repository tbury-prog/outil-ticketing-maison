<?php

namespace App\Http\Requests;

use App\Models\Application;
use App\Models\Categorie;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Création (POST) et modification (PATCH) d'une catégorie. Deux niveaux au
 * maximum ; une sous-catégorie appartient à la même application que son parent.
 */
class CategorieRequest extends FormRequest
{
    public function authorize(): bool
    {
        $categorie = $this->categorie();

        return $categorie
            ? $this->user()->can('update', $categorie)
            : $this->user()->can('create', Categorie::class);
    }

    private function categorie(): ?Categorie
    {
        $categorie = $this->route('categorie');

        return $categorie instanceof Categorie ? $categorie : null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $creation = $this->categorie() === null;

        return [
            'application' => $creation
                ? ['required', 'string', Rule::exists('applications', 'code')]
                : ['prohibited'],
            'parent_id' => ['sometimes', 'nullable', 'integer', Rule::exists('categories', 'id')],
            'nom' => [$creation ? 'required' : 'sometimes', 'required', 'string', 'max:100'],
            'ordre' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty() || ! $this->filled('parent_id')) {
                    return;
                }

                $parent = Categorie::find($this->integer('parent_id'));
                $applicationId = $this->categorie()?->application_id ?? $this->applicationCible()?->id;

                if ($parent->parent_id !== null) {
                    $validator->errors()->add('parent_id', 'Une sous-catégorie ne peut pas avoir de sous-catégorie (2 niveaux au maximum).');
                } elseif ($parent->application_id !== $applicationId) {
                    $validator->errors()->add('parent_id', 'La catégorie parente doit appartenir à la même application.');
                } elseif ($this->categorie() && $parent->is($this->categorie())) {
                    $validator->errors()->add('parent_id', 'Une catégorie ne peut pas être son propre parent.');
                } elseif ($this->categorie()?->enfants()->exists()) {
                    $validator->errors()->add('parent_id', 'Cette catégorie a des sous-catégories : elle ne peut pas devenir une sous-catégorie.');
                }
            },
        ];
    }

    public function applicationCible(): ?Application
    {
        return Application::where('code', $this->input('application'))->first();
    }
}
