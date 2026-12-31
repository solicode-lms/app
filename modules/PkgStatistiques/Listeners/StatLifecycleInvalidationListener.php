<?php

namespace Modules\PkgStatistiques\Listeners;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Core\Events\EntityLifecycleEvent;
use Modules\PkgStatistiques\Services\StatVersionResolver;

/**
 * Écouteur Gapp-natif des événements `EntityLifecycleEvent` (`Base3Service` / `YamlBase3Service` / bulk).
 */
class StatLifecycleInvalidationListener
{
    public function handle(EntityLifecycleEvent $event): void
    {
        if (!$event->entity instanceof Model) {
            return;
        }

        $entity = $event->entity;
        DB::afterCommit(static function () use ($entity): void {
            app(StatVersionResolver::class)->bumpForModel($entity);
        });
    }
}
