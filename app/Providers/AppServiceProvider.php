<?php

namespace App\Providers;

use App\Models\Alerte;
use App\Models\User;
use App\Services\Prevision\PredicteurSaturation;
use App\Services\Sources\SourceMetriques;
use App\Services\Sources\SourceSimulation;
use App\Services\Sources\SourceZabbix;
use App\Services\Zabbix\ClientZabbix;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ClientZabbix::class, fn () => ClientZabbix::depuisConfiguration());
        $this->app->bind(PredicteurSaturation::class, fn () => PredicteurSaturation::depuisConfiguration());

        // Choix de la source de métriques selon VIGIE_SOURCE (patron Stratégie)
        $this->app->bind(SourceMetriques::class, fn ($app) => match (config('vigie.source')) {
            'zabbix' => new SourceZabbix($app->make(ClientZabbix::class)),
            default => new SourceSimulation,
        });
    }

    public function boot(): void
    {
        Gate::define('administrer', fn (User $user) => $user->estAdmin());

        // Données affichées dans la barre de navigation de toutes les pages
        View::composer('layouts.app', fn ($view) => $view->with([
            'nbAlertesActives' => Alerte::nonAcquittees()->count(),
            'nomSource' => $this->app->make(SourceMetriques::class)->nom(),
        ]));
    }
}
