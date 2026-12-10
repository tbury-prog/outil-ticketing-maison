<?php

namespace App\Console\Commands;

use App\Enums\Ability;
use App\Models\Service;
use Illuminate\Console\Command;

/**
 * Crée une clé d'API pour un service, en ligne de commande (exploitation,
 * scripts). L'écran Administration › Services fait de même. Le jeton n'est
 * affiché qu'une fois : seul son hachage est stocké.
 */
class CreerJeton extends Command
{
    protected $signature = 'tickets:creer-jeton
        {source : source du service (ex. crm)}
        {--ability=* : droits du jeton (par défaut : tickets:create, tickets:read-own, comments:create)}
        {--nom=cle-api : nom du jeton}';

    protected $description = "Crée une clé d'API (jeton Sanctum) pour un service";

    public function handle(): int
    {
        $service = Service::where('source', $this->argument('source'))->first();
        if ($service === null) {
            $this->error("Aucun service avec la source « {$this->argument('source')} ».");

            return self::FAILURE;
        }

        $valides = array_map(fn (Ability $a) => $a->value, Ability::cases());
        $abilities = $this->option('ability') ?: [
            Ability::TicketsCreate->value, Ability::TicketsReadOwn->value, Ability::CommentsCreate->value,
        ];
        $inconnues = array_diff($abilities, $valides);
        if ($inconnues !== []) {
            $this->error('Abilities inconnues : '.implode(', ', $inconnues).'. Valeurs possibles : '.implode(', ', $valides));

            return self::FAILURE;
        }

        $jeton = $service->createToken($this->option('nom'), array_values($abilities));

        $this->info("Jeton créé pour le service {$service->nom} (".implode(', ', $abilities).') :');
        $this->line($jeton->plainTextToken);
        $this->warn('Copiez-le maintenant : il ne sera plus affiché.');

        return self::SUCCESS;
    }
}
