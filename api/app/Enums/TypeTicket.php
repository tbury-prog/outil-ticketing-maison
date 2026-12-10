<?php

namespace App\Enums;

/** Type d'un ticket (§ 6.4). */
enum TypeTicket: string
{
    case Bug = 'bug';
    case Amelioration = 'amelioration';
    case Nouveaute = 'nouveaute';

    public function libelle(): string
    {
        return match ($this) {
            self::Bug => 'Bug',
            self::Amelioration => 'Amélioration',
            self::Nouveaute => 'Nouvelle fonctionnalité',
        };
    }
}
