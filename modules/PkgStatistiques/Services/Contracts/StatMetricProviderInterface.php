<?php

namespace Modules\PkgStatistiques\Services\Contracts;

use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Contrat implémenté par tout fournisseur de statistiques métier (`PkgStatistiques`).
 */
interface StatMetricProviderInterface
{
    /**
     * Clé canonique unique (ex: `stats.engagement.seance`).
     */
    public function key(): string;

    /**
     * Régime de calcul officiel (`JIT`, `CACHE_COURT`, `CALCULE_UNE_SEULE_FOIS`, `CACHE_LONG_ASYNC`).
     */
    public function regime(): StatRegimeEnum;

    /**
     * Durée de rétention en secondes pour les régimes mis en cache.
     */
    public function ttlSeconds(): int;

    /**
     * Domaines d'invalidation surveillés via `StatVersionResolver`.
     *
     * @return array<int, string>
     */
    public function domains(): array;

    /**
     * Calcule la métrique en lecture seule stricte (zéro écriture SQL).
     *
     * @return array<string, mixed>
     */
    public function compute(StatScope $scope): array;

    /**
     * Détermine si le résultat comporte au moins une action à traiter (`auto_mode`).
     *
     * @param  array<string, mixed>  $payload
     */
    public function hasActionsToDo(array $payload): bool;
}
