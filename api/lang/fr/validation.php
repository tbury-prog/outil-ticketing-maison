<?php

/*
| Messages de validation en français, limités aux règles utilisées par l'API.
*/

return [
    'array' => 'Le champ :attribute doit être une liste.',
    'boolean' => 'Le champ :attribute doit être vrai ou faux.',
    'date_format' => 'Le champ :attribute doit respecter le format :format.',
    'email' => 'Le champ :attribute doit être une adresse e-mail valide.',
    'enum' => 'La valeur du champ :attribute est invalide.',
    'exists' => 'La valeur du champ :attribute est introuvable ou inactive.',
    'in' => 'La valeur du champ :attribute est invalide.',
    'integer' => 'Le champ :attribute doit être un nombre entier.',
    'max' => [
        'numeric' => 'Le champ :attribute ne doit pas dépasser :max.',
        'string' => 'Le champ :attribute ne doit pas dépasser :max caractères.',
        'array' => 'Le champ :attribute ne doit pas contenir plus de :max éléments.',
    ],
    'min' => [
        'numeric' => 'Le champ :attribute doit être supérieur ou égal à :min.',
        'string' => 'Le champ :attribute doit contenir au moins :min caractères.',
        'array' => 'Le champ :attribute doit contenir au moins :min éléments.',
    ],
    'multiple_of' => 'Le champ :attribute doit être un multiple de :value.',
    'numeric' => 'Le champ :attribute doit être un nombre.',
    'prohibited' => 'Le champ :attribute ne peut pas être modifié.',
    'regex' => 'Le format du champ :attribute est invalide.',
    'required' => 'Le champ :attribute est obligatoire.',
    'required_if' => 'Le champ :attribute est obligatoire quand :other vaut :value.',
    'string' => 'Le champ :attribute doit être un texte.',
    'unique' => 'La valeur du champ :attribute est déjà utilisée.',

    'custom' => [
        'titre' => ['required' => 'Le titre est obligatoire.'],
    ],

    'attributes' => [
        'application' => 'application',
        'assigne' => 'assigné',
        'assigne_id' => 'assigné',
        'auteur_nom' => 'auteur',
        'categorie' => 'catégorie',
        'categorie_id' => 'catégorie',
        'commentaire_refus' => 'commentaire de refus',
        'demandeur' => 'demandeur',
        'demandeur.id' => 'identifiant du demandeur',
        'demandeur.nom' => 'nom du demandeur',
        'demandeur.email' => 'e-mail du demandeur',
        'estimation_heures' => 'estimation',
        'parent_id' => 'catégorie parente',
        'password' => 'mot de passe',
        'per_page' => 'nombre par page',
        'priorite' => 'priorité',
        'prefixe' => 'préfixe',
        'texte' => 'texte',
        'titre' => 'titre',
        'visibilite' => 'visibilité',
    ],
];
