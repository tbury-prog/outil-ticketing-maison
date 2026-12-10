<?php

namespace App\Services;

use App\Models\Application;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Attribue la prochaine référence PREFIXE-NUMERO d'une application (§ 6.3).
 *
 * La ligne de l'application est verrouillée (SELECT … FOR UPDATE) le temps de
 * la transaction de création : deux créations simultanées ne peuvent pas lire
 * le même compteur. Si la création échoue, la transaction est annulée et le
 * compteur revient à sa valeur : pas de trou dans la numérotation.
 */
class GenerateurReference
{
    public function attribuer(Application $application): string
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('La référence doit être attribuée dans la transaction de création du ticket.');
        }

        $verrouillee = Application::query()->whereKey($application->getKey())->lockForUpdate()->firstOrFail();
        $numero = $verrouillee->dernier_numero + 1;
        $verrouillee->forceFill(['dernier_numero' => $numero])->save();

        $application->setRawAttributes($verrouillee->getAttributes(), true);

        return $verrouillee->prefixe.'-'.$numero;
    }
}
