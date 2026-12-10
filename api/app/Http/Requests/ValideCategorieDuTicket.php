<?php

namespace App\Http\Requests;

use App\Models\Application;
use App\Models\Categorie;
use Illuminate\Validation\Validator;

/**
 * Vérifie qu'une catégorie appartient bien à l'application du ticket.
 */
trait ValideCategorieDuTicket
{
    protected function verifierCategorie(Validator $validator, ?int $categorieId, ?Application $application): void
    {
        if ($categorieId === null || $application === null || $validator->errors()->has('categorie_id')) {
            return;
        }

        $categorie = Categorie::find($categorieId);
        if ($categorie !== null && $categorie->application_id !== $application->id) {
            $validator->errors()->add('categorie_id', "La catégorie n'appartient pas à l'application {$application->code}.");
        }
    }
}
