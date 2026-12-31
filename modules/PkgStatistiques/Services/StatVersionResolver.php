<?php

namespace Modules\PkgStatistiques\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Gestionnaire de clés versionnées par domaine et par groupe (`Versioned Scope Keys`).
 * Compatible `database`, `file`, `array` et `redis` sans dépendre de `Cache::tags()`.
 */
class StatVersionResolver
{
    public const PREFIX = 'stat_ver:';

    public const ALL_DOMAINS = [
        'taches',
        'presences',
        'seances',
        'live_coding',
        'accompagnements',
        'sessions',
        'discussions',
        'referentiel',
        'evaluations',
        'centre',
    ];

    public function getVersion(string $domain, ?int $groupeId = null): int
    {
        $key = $this->buildKey($domain, $groupeId);

        try {
            $val = Cache::get($key);
            if ($val === null) {
                return 1;
            }

            return max(1, (int) $val);
        } catch (\Throwable) {
            return 1;
        }
    }

    /**
     * Construit un jeton déterministe reflétant l'état actuel des versions pour les domaines et groupes donnés.
     *
     * @param  array<int, string>  $domains
     * @param  array<int, int>  $groupeIds
     */
    public function getVersionToken(array $domains, array $groupeIds = []): string
    {
        $normalizedDomains = array_values(array_unique(array_filter(array_map('trim', $domains))));
        sort($normalizedDomains);

        $normalizedGroupes = array_values(array_unique(array_filter(array_map(
            static fn ($id): int => (int) $id,
            $groupeIds
        ), static fn (int $id): bool => $id > 0)));
        sort($normalizedGroupes);

        $parts = [];
        foreach ($normalizedDomains as $domain) {
            if (empty($normalizedGroupes)) {
                $parts[] = $domain . ':g0=' . $this->getVersion($domain, null);
                continue;
            }

            // Si des groupes sont ciblés, lire leurs compteurs dédiés + le compteur global forcé (refresh global)
            $parts[] = $domain . ':all=' . $this->getVersion($domain . ':force', null);
            foreach ($normalizedGroupes as $gid) {
                $parts[] = $domain . ':g' . $gid . '=' . $this->getVersion($domain, $gid);
            }
        }

        return md5(implode('|', $parts));
    }

    public function bump(string $domain, ?int $groupeId = null): int
    {
        $key = $this->buildKey($domain, $groupeId);

        try {
            $current = max(1, (int) Cache::get($key, 1));
            $next = $current + 1;
            Cache::forever($key, $next);

            return $next;
        } catch (\Throwable) {
            return 1;
        }
    }

    /**
     * Invalide automatiquement les domaines déclarés par un modèle Eloquent (`$statInvalidationDomains`).
     */
    public function bumpForModel(Model $model): void
    {
        if (!property_exists($model, 'statInvalidationDomains') || empty($model->statInvalidationDomains)) {
            return;
        }

        $rules = $model->statInvalidationDomains;
        if (!is_array($rules)) {
            return;
        }

        foreach ($rules as $rule) {
            if (is_string($rule)) {
                $domain = trim($rule);
                if ($domain !== '') {
                    $this->bump($domain, null);
                    $this->bump($domain . ':force', null);
                }
                continue;
            }

            if (!is_array($rule)) {
                continue;
            }

            $domain = trim((string) ($rule['domain'] ?? ''));
            if ($domain === '') {
                continue;
            }

            $groupePath = $rule['groupe_path'] ?? null;
            $groupeId = is_string($groupePath) && $groupePath !== ''
                ? $this->resolveGroupeId($model, $groupePath)
                : null;

            // Toujours incrémenter le compteur global du domaine (vues centre / sans filtre groupe)
            $this->bump($domain, null);

            if ($groupeId !== null && $groupeId > 0) {
                $this->bump($domain, $groupeId);
            } else {
                // Si le groupe n'a pas pu être résolu, invalider aussi les vues filtrées par groupe via `:force`
                $this->bump($domain . ':force', null);
            }
        }
    }

    /**
     * Invalide manuellement toutes les versions d'un périmètre donné (bouton global "Actualiser les données").
     *
     * @param  array<int, string>  $domains
     */
    public function bumpScope(StatScope $scope, array $domains = []): void
    {
        $targets = !empty($domains) ? $domains : self::ALL_DOMAINS;
        foreach ($targets as $domain) {
            if (empty($scope->groupeIds)) {
                $this->bump($domain, null);
                $this->bump($domain . ':force', null);
                continue;
            }

            foreach ($scope->groupeIds as $gid) {
                $this->bump($domain, $gid);
            }
        }
    }

    protected function buildKey(string $domain, ?int $groupeId = null): string
    {
        return $groupeId !== null && $groupeId > 0
            ? self::PREFIX . 'groupe:' . $groupeId . ':' . $domain
            : self::PREFIX . 'global:' . $domain;
    }

    protected function resolveGroupeId(Model $model, string $path): ?int
    {
        try {
            if (!str_contains($path, '.')) {
                $val = $model->getAttribute($path);

                return is_numeric($val) && (int) $val > 0 ? (int) $val : null;
            }

            $segments = explode('.', $path);
            $current = $model;
            foreach ($segments as $index => $segment) {
                if ($current === null) {
                    return null;
                }

                $isLast = ($index === count($segments) - 1);
                if ($isLast) {
                    $val = $current instanceof Model ? $current->getAttribute($segment) : ($current->{$segment} ?? null);

                    return is_numeric($val) && (int) $val > 0 ? (int) $val : null;
                }

                if ($current instanceof Model) {
                    if ($current->relationLoaded($segment)) {
                        $current = $current->getRelation($segment);
                    } elseif (method_exists($current, $segment)) {
                        $current = $current->{$segment}()->first();
                    } else {
                        return null;
                    }
                } else {
                    return null;
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
