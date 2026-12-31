<?php

namespace Modules\PkgConsolePilotage\App\Providers\Base;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class BasePkgConsolePilotageServiceProvider extends ServiceProvider
{
    public function register()
    {
        $servicesPath = __DIR__ . '/../../../Services';
        $namespace = 'Modules\\PkgConsolePilotage\\Services\\';

        if (is_dir($servicesPath)) {
            foreach (File::files($servicesPath) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }
                $className = pathinfo($file->getFilename(), PATHINFO_FILENAME);
                $fullClass = $namespace . $className;

                if (class_exists($fullClass)) {
                    $this->app->singleton($fullClass, static fn () => new $fullClass());
                }
            }
        }
    }

    public function boot()
    {
        $routesDir = __DIR__ . '/../../../Routes';
        if (is_dir($routesDir)) {
            $routeFiles = collect(File::allFiles($routesDir))
                ->sortBy(static function ($file) {
                    $name = $file->getFilename();

                    return match (true) {
                        str_contains($name, '.custom.') => 0,
                        str_contains($name, '.api.') => 1,
                        default => 10,
                    };
                });
            foreach ($routeFiles as $routeFile) {
                Route::middleware(['web'])->group(static function () use ($routeFile) {
                    require $routeFile->getPathname();
                });
            }
        }

        $this->loadViewsFrom(__DIR__ . '/../../../resources/views', 'PkgConsolePilotage');
        $this->loadTranslationsFrom(__DIR__ . '/../../../resources/lang', 'PkgConsolePilotage');
    }
}
