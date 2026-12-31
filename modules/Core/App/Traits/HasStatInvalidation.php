<?php

namespace Modules\Core\App\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\PkgStatistiques\Services\StatVersionResolver;

/**
 * Crochet Gapp-natif d'invalidation de versions statistiques (`PkgStatistiques`).
 * Déclenché automatiquement via `Model::bootTraits()` sur `saved` et `deleted`,
 * exclusivement après validation transactionnelle (`DB::afterCommit`).
 */
trait HasStatInvalidation
{
    /**
     * Déclaration des domaines statistiques invalidés lors d'une mutation de ce modèle.
     * Exemple : `[['domain' => 'taches', 'groupe_path' => 'realisationProjet.affectationProjet.groupe_id']]`
     *
     * @var array<int, string|array{domain: string, groupe_path?: ?string}>
     */
    public array $statInvalidationDomains = [];

    protected static function bootHasStatInvalidation(): void
    {
        $callback = static function (Model $model): void {
            if (empty($model->statInvalidationDomains)) {
                return;
            }
            if (!class_exists(StatVersionResolver::class)) {
                return;
            }

            try {
                DB::afterCommit(static function () use ($model): void {
                    try {
                        app(StatVersionResolver::class)->bumpForModel($model);
                    } catch (\Throwable) {
                        // Ne jamais interrompre une transaction métier sur erreur de cache
                    }
                });
            } catch (\Throwable) {
                // Repli si DB non initialisée en test unitaire isolé
                try {
                    app(StatVersionResolver::class)->bumpForModel($model);
                } catch (\Throwable) {
                }
            }
        };

        static::saved($callback);
        static::deleted($callback);
    }
}
