<?php

namespace App\Enums;

/** Auteur d'une action : un utilisateur de l'équipe ou un service (clé d'API). */
enum TypeActeur: string
{
    case Utilisateur = 'utilisateur';
    case Service = 'service';
}
