<?php

namespace Modules\PkgStatistiques\App\Providers;

use Illuminate\Support\Facades\Event;
use Modules\Core\Events\EntityLifecycleEvent;
use Modules\PkgStatistiques\App\Providers\Base\BasePkgStatistiquesServiceProvider;
use Modules\PkgStatistiques\Listeners\StatLifecycleInvalidationListener;
use Modules\PkgStatistiques\Services\StatEngine;
use Modules\PkgStatistiques\Services\StatVersionResolver;

class PkgStatistiquesServiceProvider extends BasePkgStatistiquesServiceProvider
{
    public function register()
    {
        parent::register();

        $this->app->singleton(StatVersionResolver::class, static function () {
            return new StatVersionResolver();
        });

        // Enregistrement `scoped` obligatoire : 1 instance par requête HTTP (zéro fuite de mémoïsation)
        $this->app->scoped(StatEngine::class, function ($app) {
            $engine = new StatEngine($app->make(StatVersionResolver::class));
            foreach ($this->providerClasses() as $providerClass) {
                if (class_exists($providerClass)) {
                    $engine->register($app->make($providerClass));
                }
            }

            return $engine;
        });
    }

    public function boot()
    {
        parent::boot();

        Event::listen(EntityLifecycleEvent::class, StatLifecycleInvalidationListener::class);
    }

    /**
     * Liste canonique des fournisseurs de statistiques enregistrés dans `StatEngine`.
     *
     * @return array<int, class-string>
     */
    protected function providerClasses(): array
    {
        return [
            \Modules\PkgStatistiques\Services\Providers\EngagementStatsProvider::class,
            \Modules\PkgStatistiques\Services\Providers\EncadrementStatsProvider::class,
            \Modules\PkgStatistiques\Services\Providers\ValidationStatsProvider::class,
            \Modules\PkgStatistiques\Services\Providers\BlocageStatsProvider::class,
            \Modules\PkgStatistiques\Services\Providers\ApprenantDashboardStatsProvider::class,
            \Modules\PkgStatistiques\Services\Providers\CoordReferentielStatsProvider::class,
            \Modules\PkgStatistiques\Services\Providers\AssiduiteStatsProvider::class,
            \Modules\PkgStatistiques\Services\Providers\AbsentsJourStatsProvider::class,
            \Modules\PkgStatistiques\Services\Providers\CentrePilotageStatsProvider::class,
            \Modules\PkgStatistiques\Services\Providers\GatingRechercheStatsProvider::class,
        ];
    }
}
