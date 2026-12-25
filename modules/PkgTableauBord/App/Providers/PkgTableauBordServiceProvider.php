<?php

namespace Modules\PkgTableauBord\App\Providers;

use Illuminate\Support\Facades\Gate;
use Modules\PkgTableauBord\App\Providers\Base\BasePkgTableauBordServiceProvider;
use Modules\PkgTableauBord\Models\SuiviAccompagnement;
use Modules\PkgTableauBord\Policies\SuiviAccompagnementPolicy;

class PkgTableauBordServiceProvider extends BasePkgTableauBordServiceProvider
{
    public function boot()
    {
        parent::boot();

        Gate::policy(SuiviAccompagnement::class, SuiviAccompagnementPolicy::class);
    }
}
