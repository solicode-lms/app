<?php

namespace Modules\PkgGapp\App\Providers;

use Modules\PkgGapp\App\Providers\Base\BasePkgGappServiceProvider;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;

class PkgGappServiceProvider extends BasePkgGappServiceProvider
{
    public function register()
    {
        parent::register();

        $this->app->singleton(YamlGappRepository::class, static fn () => new YamlGappRepository());
    }

    public function boot()
    {
        parent::boot();
    }
}
