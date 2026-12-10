<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Gestion des comptes de l'équipe par un admin (§ 12.7). Le mot de passe est
 * généré et affiché une seule fois (aucun e-mail en V1, § 18.5). Garde-fous :
 * un admin ne peut ni se désactiver ni changer son propre rôle, et il reste
 * toujours au moins un admin actif.
 */
class GestionUtilisateurs
{
    public const LONGUEUR_MOT_DE_PASSE = 16;

    /**
     * @param  array<string, mixed>  $donnees
     * @return array{0: Utilisateur, 1: string} l'utilisateur et son mot de passe en clair
     */
    public function creer(array $donnees): array
    {
        $motDePasse = $this->genererMotDePasse();
        $utilisateur = Utilisateur::create([
            'nom' => $donnees['nom'],
            'initiales' => $donnees['initiales'] ?? $this->initiales($donnees['nom']),
            'email' => mb_strtolower($donnees['email']),
            'role' => $donnees['role'],
            'password' => $motDePasse,
            'actif' => true,
        ]);

        return [$utilisateur, $motDePasse];
    }

    /** @param array<string, mixed> $donnees */
    public function modifier(Utilisateur $cible, array $donnees, Utilisateur $admin): Utilisateur
    {
        if ($cible->is($admin)) {
            if (array_key_exists('actif', $donnees) && ! $donnees['actif']) {
                throw ValidationException::withMessages(['actif' => 'Vous ne pouvez pas désactiver votre propre compte.']);
            }
            if (isset($donnees['role']) && $donnees['role'] !== Role::Admin->value) {
                throw ValidationException::withMessages(['role' => 'Vous ne pouvez pas retirer votre propre rôle d\'admin.']);
            }
        }

        if (isset($donnees['email'])) {
            $donnees['email'] = mb_strtolower($donnees['email']);
        }

        return DB::transaction(function () use ($cible, $donnees) {
            $cible->fill($donnees);
            $perdAdmin = $cible->getOriginal('role') === Role::Admin && $cible->getOriginal('actif')
                && ($cible->role !== Role::Admin || ! $cible->actif);
            if ($perdAdmin && ! $this->resteUnAutreAdmin($cible)) {
                throw ValidationException::withMessages(['role' => 'Il doit rester au moins un admin actif.']);
            }

            $cible->save();
            if (! $cible->actif) {
                $this->fermerSessions($cible);
            }

            return $cible;
        });
    }

    /** Nouveau mot de passe, affiché une seule fois ; les sessions ouvertes sont fermées. */
    public function reinitialiserMotDePasse(Utilisateur $cible): string
    {
        $motDePasse = $this->genererMotDePasse();
        $cible->update(['password' => $motDePasse]);
        $this->fermerSessions($cible);

        return $motDePasse;
    }

    /** Changement par l'utilisateur lui-même : ses autres sessions sont fermées. */
    public function changerMotDePasse(Utilisateur $utilisateur, string $nouveau, ?string $sessionCourante): void
    {
        $utilisateur->update(['password' => $nouveau]);
        $this->fermerSessions($utilisateur, sauf: $sessionCourante);
    }

    private function resteUnAutreAdmin(Utilisateur $cible): bool
    {
        return Utilisateur::query()
            ->whereKeyNot($cible->id)
            ->where('role', Role::Admin)
            ->where('actif', true)
            ->lockForUpdate()
            ->exists();
    }

    private function fermerSessions(Utilisateur $utilisateur, ?string $sauf = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }
        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $utilisateur->id)
            ->when($sauf, fn ($q) => $q->where('id', '!=', $sauf))
            ->delete();
    }

    private function genererMotDePasse(): string
    {
        return Str::password(self::LONGUEUR_MOT_DE_PASSE, symbols: false);
    }

    private function initiales(string $nom): string
    {
        $mots = preg_split('/\s+/', trim($nom)) ?: [];

        return mb_strtoupper(implode('', array_map(fn ($m) => mb_substr($m, 0, 1), array_slice($mots, 0, 2))));
    }
}
