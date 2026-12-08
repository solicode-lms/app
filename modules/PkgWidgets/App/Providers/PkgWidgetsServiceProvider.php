<?php

namespace Modules\PkgWidgets\App\Providers;

use Modules\PkgWidgets\App\Console\Commands\SnapshotRechercheCommand;
use Modules\PkgWidgets\App\Providers\Base\BasePkgWidgetsServiceProvider;

class PkgWidgetsServiceProvider extends BasePkgWidgetsServiceProvider
{
    public function boot()
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([
                SnapshotRechercheCommand::class,
            ]);
        }
    }
}
