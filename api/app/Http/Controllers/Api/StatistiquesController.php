<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StatistiquesRequest;
use App\Services\StatistiquesTickets;
use Illuminate\Http\JsonResponse;

class StatistiquesController extends Controller
{
    /**
     * Indicateurs du tableau de bord.
     *
     * Période : du / au (AAAA-MM-JJ), par défaut les 6 derniers mois (mois en cours compris), 36 mois au plus.
     * Filtre facultatif : application (code). Le délai moyen et les séries « par_mois » portent sur la période ;
     * les tickets ouverts, le temps restant, la répartition et les plus anciens décrivent la situation actuelle ;
     * « termines_ce_mois » porte sur le mois en cours. Réservé à l'équipe (lecteur compris).
     */
    public function __invoke(StatistiquesRequest $request, StatistiquesTickets $statistiques): JsonResponse
    {
        return response()->json([
            'data' => $statistiques->calculer($request->du(), $request->au(), $request->application()),
        ]);
    }
}
