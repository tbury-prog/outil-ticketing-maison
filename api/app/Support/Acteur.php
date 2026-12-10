<?php

namespace App\Support;

use App\Enums\TypeActeur;
use App\Models\Service;
use App\Models\Utilisateur;
use InvalidArgumentException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Auteur d'une action (création, modification, commentaire…) : un utilisateur
 * de l'équipe ou un service authentifié par sa clé d'API.
 *
 * Pour un service, l'id retenu est celui de la clé d'API (§ 7 : createur_id)
 * et le nom affiché est « Service <nom> » (§ 6.5).
 */
final readonly class Acteur
{
    private function __construct(
        public TypeActeur $type,
        public int $id,
        public string $nom,
        public ?Utilisateur $utilisateur = null,
        public ?Service $service = null,
    ) {}

    public static function depuis(Utilisateur|Service $auteur): self
    {
        if ($auteur instanceof Utilisateur) {
            return new self(TypeActeur::Utilisateur, $auteur->id, $auteur->nom, utilisateur: $auteur);
        }

        $jeton = $auteur->currentAccessToken();
        if (! $jeton instanceof PersonalAccessToken) {
            throw new InvalidArgumentException('Un service agit toujours avec une clé d\'API.');
        }

        return new self(TypeActeur::Service, $jeton->getKey(), 'Service '.$auteur->nom, service: $auteur);
    }

    public function estService(): bool
    {
        return $this->type === TypeActeur::Service;
    }

    /** @return array{auteur_type: string, auteur_id: int, auteur_nom: string} */
    public function colonnesAuteur(): array
    {
        return [
            'auteur_type' => $this->type->value,
            'auteur_id' => $this->id,
            'auteur_nom' => $this->nom,
        ];
    }
}
