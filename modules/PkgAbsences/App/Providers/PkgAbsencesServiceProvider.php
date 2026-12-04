<?php

namespace Modules\PkgAbsences\App\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Modules\PkgAbsences\App\Console\Commands\SyncSeancesAutomatiquesCommand;
use Modules\PkgAbsences\App\Providers\Base\BasePkgAbsencesServiceProvider;

class PkgAbsencesServiceProvider extends BasePkgAbsencesServiceProvider
{
    public function boot()
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([
                SyncSeancesAutomatiquesCommand::class,
            ]);

            // ->everyFiveMinutes()
            $this->app->booted(function () {
                $schedule = $this->app->make(Schedule::class);
                $schedule->command('pkg-absences:sync-seances')
                    ->everyMinute()
                    ->withoutOverlapping();
            });
        }
    }
}
