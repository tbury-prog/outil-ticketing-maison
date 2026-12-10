<?php

namespace App\Enums;

/** Priorité d'un ticket (§ 6.4). */
enum PrioriteTicket: string
{
    case Basse = 'basse';
    case Normale = 'normale';
    case Haute = 'haute';

    public function libelle(): string
    {
        return match ($this) {
            self::Basse => 'Basse',
            self::Normale => 'Normale',
            self::Haute => 'Haute',
        };
    }
}
