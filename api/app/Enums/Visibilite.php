<?php

namespace App\Enums;

/** Visibilité d'un commentaire (§ 6.6). */
enum Visibilite: string
{
    case Interne = 'interne';
    case Publique = 'publique';
}
