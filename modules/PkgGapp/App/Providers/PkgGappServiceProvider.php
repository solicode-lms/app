<?php

namespace Modules\PkgGapp\App\Providers;

use Modules\PkgGapp\App\Console\Commands\GappMetaSetCommand;
use Modules\PkgGapp\App\Providers\Base\BasePkgGappServiceProvider;

class PkgGappServiceProvider extends BasePkgGappServiceProvider
{
    public function boot()
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([
                GappMetaSetCommand::class,
            ]);
        }
    }
}
