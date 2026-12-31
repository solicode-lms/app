<?php

namespace Modules\PkgStatistiques\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatMetricResult;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Moteur central `PkgStatistiques` (enregistré en `scoped` par requête HTTP).
 * Partage les calculs entre KPI, Widgets, Consoles de Pilotage et Analytique selon les 4 régimes.
 */
class StatEngine
{
    /** @var array<string, StatMetricProviderInterface> */
    protected array $providers = [];

    /** @var array<string, StatMetricResult> */
    protected array $requestMemo = [];

    /** @var array<string, Carbon> */
    protected array $computedTimestamps = [];

    protected bool $forceRefreshNextRequest = false;

    public function __construct(
        protected StatVersionResolver $versionResolver
    ) {
    }

    public function register(StatMetricProviderInterface $provider): void
    {
        $this->providers[$provider->key()] = $provider;
    }

    public function hasProvider(string $metricKey): bool
    {
        return isset($this->providers[$metricKey]);
    }

    /**
     * @return array<int, string>
     */
    public function registeredKeys(): array
    {
        return array_keys($this->providers);
    }

    public function setForceRefresh(bool $force = true): void
    {
        $this->forceRefreshNextRequest = $force;
        if ($force) {
            $this->requestMemo = [];
        }
    }

    public function resolve(string $metricKey, StatScope $scope): StatMetricResult
    {
        $provider = $this->providers[$metricKey] ?? null;
        if (!$provider) {
            throw new InvalidArgumentException("Fournisseur statistique introuvable pour la clé : {$metricKey}");
        }

        $effectiveForce = $scope->forceRefresh || $this->forceRefreshNextRequest;
        $effectiveScope = $effectiveForce && !$scope->forceRefresh
            ? $scope->withForceRefresh(true)
            : $scope;

        $regime = $provider->regime();
        if ($regime === StatRegimeEnum::JIT) {
            $memoKey = $metricKey . ':' . $effectiveScope->fingerprint();
            if (!$effectiveForce && isset($this->requestMemo[$memoKey])) {
                return $this->requestMemo[$memoKey];
            }

            $payload = $provider->compute($effectiveScope);
            $result = new StatMetricResult(
                key: $metricKey,
                regime: $regime,
                payload: $payload,
                computedAt: Carbon::now(),
                fromCache: false,
                hasActionsToDo: $provider->hasActionsToDo($payload),
            );
            $this->recordResult($memoKey, $result);

            return $result;
        }

        $versionToken = $this->versionResolver->getVersionToken(
            $provider->domains(),
            $effectiveScope->groupeIds
        );
        $memoKey = $metricKey . ':' . $effectiveScope->fingerprint() . ':v' . $versionToken;
        if (!$effectiveForce && isset($this->requestMemo[$memoKey])) {
            return $this->requestMemo[$memoKey];
        }
        $cacheKey = 'stat:' . $memoKey;

        if (!$effectiveForce) {
            try {
                $cached = Cache::get($cacheKey);
                if (is_array($cached) && array_key_exists('payload', $cached)) {
                    $result = StatMetricResult::fromCacheArray($cached);
                    $this->recordResult($memoKey, $result);

                    return $result;
                }
            } catch (\Throwable) {
                // Bascule silencieuse sur calcul frais si le store de cache est indisponible
            }
        }

        $payload = $provider->compute($effectiveScope);
        $result = new StatMetricResult(
            key: $metricKey,
            regime: $regime,
            payload: $payload,
            computedAt: Carbon::now(),
            fromCache: false,
            hasActionsToDo: $provider->hasActionsToDo($payload),
        );

        $ttl = max(1, $provider->ttlSeconds() ?: $regime->defaultTtlSeconds());
        try {
            Cache::put($cacheKey, $result->toCacheArray(), now()->addSeconds($ttl));
        } catch (\Throwable) {
            // Ne jamais bloquer l'affichage si le cache est en lecture seule
        }

        $this->recordResult($memoKey, $result);

        return $result;
    }

    /**
     * Retourne la date de calcul la plus ancienne parmi les métriques résolues sur la requête.
     */
    public function getOldestComputedAt(): ?Carbon
    {
        if (empty($this->computedTimestamps)) {
            return null;
        }

        $oldest = null;
        foreach ($this->computedTimestamps as $ts) {
            if ($oldest === null || $ts->lt($oldest)) {
                $oldest = $ts;
            }
        }

        return $oldest;
    }

    /**
     * Force l'invalidation du périmètre (action du bouton global "Actualiser les données").
     *
     * @param  array<int, string>  $domains
     */
    public function refreshForScope(StatScope $scope, array $domains = []): void
    {
        $this->versionResolver->bumpScope($scope, $domains);
        $this->resetRequestMemo();
    }

    public function resetRequestMemo(): void
    {
        $this->requestMemo = [];
        $this->computedTimestamps = [];
    }

    public function versionResolver(): StatVersionResolver
    {
        return $this->versionResolver;
    }

    protected function recordResult(string $memoKey, StatMetricResult $result): void
    {
        $this->requestMemo[$memoKey] = $result;
        $this->computedTimestamps[$memoKey] = $result->computedAt;
    }
}
