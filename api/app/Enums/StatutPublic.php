<?php

namespace App\Enums;

/** Statut vu par les demandeurs (§ 6.2). */
enum StatutPublic: string
{
    case Recue = 'recue';
    case PriseEnCompte = 'prise_en_compte';
    case EnCours = 'en_cours';
    case Livree = 'livree';
    case NonRetenue = 'non_retenue';

    public function libelle(): string
    {
        return match ($this) {
            self::Recue => 'Reçue',
            self::PriseEnCompte => 'Prise en compte',
            self::EnCours => 'En cours',
            self::Livree => 'Livrée',
            self::NonRetenue => 'Non retenue',
        };
    }

    /** Étape de la barre d'avancement (0 à 3). */
    public function etape(): int
    {
        return match ($this) {
            self::Recue => 0,
            self::PriseEnCompte, self::NonRetenue => 1,
            self::EnCours => 2,
            self::Livree => 3,
        };
    }
}
