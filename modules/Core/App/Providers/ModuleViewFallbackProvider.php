<?php

namespace Modules\Core\App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ModuleViewFallbackProvider extends ServiceProvider
{
    /**
     * Cache des chemins compilés normalisés des vues custom.
     *
     * @var array<string, string>
     */
    private array $compiledPathCache = [];

    /**
     * Bootstrap any application services.
     */
    public function boot()
    {
        // Intercepter les vues pour les namespaces correspondant à "Pkg*::*" et "Core::*"
        View::composer(['Pkg*::*', 'Core::*'], function ($view) {
            $originalView = $view->getName();

            $segments = explode('.', $originalView);
            $namespaceAndFirstSegment = explode('::', $segments[0]);

            if (count($namespaceAndFirstSegment) !== 2) {
                return;
            }

            $namespace = $namespaceAndFirstSegment[0];
            $firstSegment = $namespaceAndFirstSegment[1];
            $fallbackView = $namespace . '::' . $firstSegment . '.custom.' . implode('.', array_slice($segments, 1));

            if (!view()->exists($fallbackView)) {
                return;
            }

            $fallbackPath = view($fallbackView)->getPath();
            if ($view->getPath() === $fallbackPath) {
                return;
            }

            // Éviter la récursion si la vue custom active appelle elle-même @extends / @include sur la vue de base
            $compiledFallback = $this->compiledPathCache[$fallbackPath] ??= str_replace(
                '\\',
                '/',
                app('blade.compiler')->getCompiledPath($fallbackPath)
            );

            foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 25) as $frame) {
                if (isset($frame['file']) && str_replace('\\', '/', $frame['file']) === $compiledFallback) {
                    return;
                }
            }

            $view->setPath($fallbackPath);
        });
    }
}
