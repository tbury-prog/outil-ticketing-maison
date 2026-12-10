<?php

namespace App\Enums;

/** Rôle d'un utilisateur de l'équipe (§ 4). */
enum Role: string
{
    case Admin = 'admin';
    case Membre = 'membre';
    case Lecteur = 'lecteur';
}
