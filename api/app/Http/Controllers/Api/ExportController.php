<?php

namespace App\Http\Controllers\Api;

use App\Exports\TicketsExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\ExporterTicketsRequest;
use App\Services\FiltreTickets;
use Maatwebsite\Excel\Excel as FormatExcel;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    /**
     * Export Excel de la liste.
     *
     * Mêmes filtres et même tri que GET /tickets, sans pagination. « colonnes=application,statut… »
     * limite le fichier à ces colonnes (référence et titre toujours présents) ; sans ce paramètre,
     * toutes les colonnes du § 11. Réservé à l'équipe (lecteur compris). Fichier « tickets_AAAA-MM-JJ.xlsx ».
     */
    public function __invoke(ExporterTicketsRequest $request, FiltreTickets $filtre): BinaryFileResponse
    {
        $export = new TicketsExport($filtre->requete($request->validated()), $request->colonnes());
        $nom = 'tickets_'.now(config('tickets.fuseau'))->format('Y-m-d').'.xlsx';

        return Excel::download($export, $nom, FormatExcel::XLSX);
    }
}
