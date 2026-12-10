<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Service CRM, client de l'API. Pour lui créer une clé d'API :
 * php artisan tickets:creer-jeton crm
 */
class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        Service::firstOrCreate(['source' => 'crm'], [
            'nom' => 'CRM',
            'application_defaut_id' => Application::where('code', 'CRM')->value('id'),
        ]);
    }
}
