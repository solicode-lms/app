<?php

namespace Modules\Core\App\Providers;

use Illuminate\Routing\Router;
use Modules\Core\App\Http\Middleware\TrackTopMenuVisit;
use Modules\Core\App\Providers\Base\BaseCoreServiceProvider;

class CoreServiceProvider extends BaseCoreServiceProvider
{
    public function boot()
    {
        parent::boot();

        $this->app->make(Router::class)->pushMiddlewareToGroup('web', TrackTopMenuVisit::class);
    }
}
