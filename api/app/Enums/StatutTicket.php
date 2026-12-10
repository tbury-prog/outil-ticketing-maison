<?php

namespace App\Enums;

/** Statut interne d'un ticket, dans l'ordre du Kanban (§ 6.1). */
enum StatutTicket: string
{
    case ATrier = 'a_trier';
    case AFaire = 'a_faire';
    case EnCours = 'en_cours';
    case EnTest = 'en_test';
    case Fait = 'fait';
    case Refuse = 'refuse';

    public function libelle(): string
    {
        return match ($this) {
            self::ATrier => 'À trier',
            self::AFaire => 'À faire',
            self::EnCours => 'En cours',
            self::EnTest => 'En test',
            self::Fait => 'Fait',
            self::Refuse => 'Refusé',
        };
    }

    public function couleur(): string
    {
        return match ($this) {
            self::ATrier => '#6B7280',
            self::AFaire => '#2563EB',
            self::EnCours => '#D97706',
            self::EnTest => '#7C3AED',
            self::Fait => '#059669',
            self::Refuse => '#DC2626',
        };
    }

    /** Groupe « Fermé » : fait et refuse. Les autres sont « Ouvert ». */
    public function estFerme(): bool
    {
        return in_array($this, [self::Fait, self::Refuse], true);
    }

    public function estOuvert(): bool
    {
        return ! $this->estFerme();
    }

    public function statutPublic(): StatutPublic
    {
        return match ($this) {
            self::ATrier => StatutPublic::Recue,
            self::AFaire => StatutPublic::PriseEnCompte,
            self::EnCours, self::EnTest => StatutPublic::EnCours,
            self::Fait => StatutPublic::Livree,
            self::Refuse => StatutPublic::NonRetenue,
        };
    }

    /** @return list<string> */
    public static function ouverts(): array
    {
        return array_values(array_map(
            fn (self $s) => $s->value,
            array_filter(self::cases(), fn (self $s) => $s->estOuvert()),
        ));
    }
}
