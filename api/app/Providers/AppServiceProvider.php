<?php

namespace App\Providers;

use App\Models\Application;
use App\Models\Categorie;
use App\Models\Service;
use App\Models\Utilisateur;
use App\Policies\DemandeurPolicy;
use App\Policies\ReferentielPolicy;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());

        // Les jetons Sanctum sont rattachés aux services (tokenable_type = « service »).
        Relation::morphMap([
            'service' => Service::class,
            'utilisateur' => Utilisateur::class,
        ]);

        Gate::policy(Application::class, ReferentielPolicy::class);
        Gate::policy(Categorie::class, ReferentielPolicy::class);
        Gate::define('voir-demandes', [DemandeurPolicy::class, 'voirDemandes']);

        $this->configurerLimitesDeDebit();
        $this->configurerDocumentationApi();
    }

    private function configurerLimitesDeDebit(): void
    {
        // § 8.2 : N requêtes par minute et par jeton (ou par utilisateur pour l'équipe).
        RateLimiter::for('api', function (Request $request) {
            $acteur = $request->user();
            $cle = match (true) {
                $acteur instanceof Service && $acteur->currentAccessToken() instanceof PersonalAccessToken => 'jeton:'.$acteur->currentAccessToken()->getKey(),
                $acteur instanceof Utilisateur => 'utilisateur:'.$acteur->id,
                default => 'ip:'.$request->ip(),
            };

            return Limit::perMinute(config('tickets.limite_debit'))->by($cle);
        });

        // Connexion de l'équipe : protège contre les essais de mots de passe en rafale.
        RateLimiter::for('connexion', fn (Request $request) => Limit::perMinute(5)
            ->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()));
    }

    private function configurerDocumentationApi(): void
    {
        Scramble::configure()
            ->routes(fn ($route) => str_starts_with($route->uri, 'api/v1'))
            ->withDocumentTransformers(function (OpenApi $openApi) {
                $openApi->secure(SecurityScheme::http('bearer'));
            });
    }
}
