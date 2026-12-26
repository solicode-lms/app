<?php

namespace Modules\Core\Services;

use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Menus\MenuRegistry;
use Modules\PkgAutorisation\Models\User;

/**
 * Service de suivi des consultations et de calcul des raccourcis dynamiques
 * les plus consultés dans la barre supérieure ActiveUI (`layouts.tw._topbar`).
 */
class TopMenuShortcutService
{
    public const DEFAULT_LIMIT = 5;
    public const PARAM_KEY = 'top_menu_visits';
    public const MAX_TRACKED_ROUTES_PER_SCOPE = 40;

    public function __construct(
        protected ?ActiveRoleService $activeRoleService = null,
        protected ?MenuItemService $menuItemService = null,
        protected ?UserPackageParametreService $parametreService = null,
    ) {
    }

    /**
     * Enregistre une consultation d'écran navigable pour `$user` dans son rôle actif.
     */
    public function recordVisit(User $user, string $routeName): void
    {
        $routeName = trim($routeName);
        if ($routeName === '' || !$this->hasParametresTable()) {
            return;
        }

        $candidates = $this->getNavigableCandidatesForUser($user);
        if (!isset($candidates[$routeName])) {
            return;
        }

        $scope = $this->resolveScope($user);
        $data = $this->parametreService()->getParametre(
            $user->id,
            ActiveRoleService::PARAM_PACKAGE,
            self::PARAM_KEY,
            []
        );

        $counts = is_array($data['counts'] ?? null) ? $data['counts'] : [];
        $lastVisitedAt = is_array($data['last_visited_at'] ?? null) ? $data['last_visited_at'] : [];

        $scopeCounts = is_array($counts[$scope] ?? null) ? $counts[$scope] : [];
        $scopeLastVisited = is_array($lastVisitedAt[$scope] ?? null) ? $lastVisitedAt[$scope] : [];

        $scopeCounts[$routeName] = (int) ($scopeCounts[$routeName] ?? 0) + 1;
        $scopeLastVisited[$routeName] = (float) now()->format('U.u');

        if (count($scopeCounts) > self::MAX_TRACKED_ROUTES_PER_SCOPE) {
            [$scopeCounts, $scopeLastVisited] = $this->pruneScopeTracking($scopeCounts, $scopeLastVisited);
        }

        $counts[$scope] = $scopeCounts;
        $lastVisitedAt[$scope] = $scopeLastVisited;

        $this->parametreService()->setParametres(
            $user->id,
            ActiveRoleService::PARAM_PACKAGE,
            [
                self::PARAM_KEY => [
                    'counts' => $counts,
                    'last_visited_at' => $lastVisitedAt,
                ],
            ]
        );
    }

    /**
     * Retourne les `$limit` écrans de menu les plus consultés par `$user` pour son rôle actif.
     * Retourne `[]` si aucune visite n'est enregistrée (démarrage à froid à `0` bouton).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getTopItemsForUser(User $user, int $limit = self::DEFAULT_LIMIT): array
    {
        if ($limit <= 0 || !$this->hasParametresTable()) {
            return [];
        }

        $scope = $this->resolveScope($user);
        $data = $this->parametreService()->getParametre(
            $user->id,
            ActiveRoleService::PARAM_PACKAGE,
            self::PARAM_KEY,
            []
        );

        $scopeCounts = is_array($data['counts'][$scope] ?? null) ? $data['counts'][$scope] : [];
        if (empty($scopeCounts)) {
            return [];
        }

        $scopeLastVisited = is_array($data['last_visited_at'][$scope] ?? null)
            ? $data['last_visited_at'][$scope]
            : [];

        $candidates = $this->getNavigableCandidatesForUser($user);
        if (empty($candidates)) {
            return [];
        }

        $matched = [];
        foreach ($candidates as $routeName => $candidate) {
            $visits = (int) ($scopeCounts[$routeName] ?? 0);
            if ($visits < 1) {
                continue;
            }

            $candidate['visits'] = $visits;
            $candidate['last_visited_at'] = (float) ($scopeLastVisited[$routeName] ?? 0);
            $matched[] = $candidate;
        }

        if (empty($matched)) {
            return [];
        }

        usort($matched, static function (array $a, array $b): int {
            if ($a['visits'] !== $b['visits']) {
                return $b['visits'] <=> $a['visits'];
            }

            if ($a['last_visited_at'] !== $b['last_visited_at']) {
                return $b['last_visited_at'] <=> $a['last_visited_at'];
            }

            return ($a['ordre'] ?? 0) <=> ($b['ordre'] ?? 0);
        });

        return array_slice($matched, 0, $limit);
    }

    /**
     * Retourne les écrans navigables accessibles à `$user` pour son rôle actif, indexés par `route_name`.
     *
     * @return array<string, array<string, mixed>>
     */
    public function getNavigableCandidatesForUser(User $user): array
    {
        $flatItems = $this->menuItemService()->getFlatAccessibleItemsForUser($user);
        $candidates = [];

        if (!empty($flatItems)) {
            foreach ($flatItems as $item) {
                $routeName = (string) ($item['route_name'] ?? '');
                if ($routeName === '') {
                    continue;
                }

                if (isset($candidates[$routeName])) {
                    if (!empty($item['is_active'])) {
                        $candidates[$routeName]['is_active'] = true;
                    }
                    continue;
                }

                $candidates[$routeName] = $item;
            }

            return $candidates;
        }

        $activeRoleService = $this->activeRoleService();
        $discoveredByModule = MenuRegistry::discoverModuleIndexEntries();
        $ordre = 1;

        foreach ($discoveredByModule as $entries) {
            foreach ($entries as $entry) {
                $routeName = (string) ($entry['route_name'] ?? '');
                if ($routeName === '' || isset($candidates[$routeName]) || !Route::has($routeName)) {
                    continue;
                }

                $permissionName = (string) ($entry['permission_name'] ?? '');
                if ($permissionName !== '' && !$activeRoleService->uiCan($user, $permissionName)) {
                    continue;
                }

                try {
                    $url = route($routeName);
                } catch (\Throwable) {
                    continue;
                }

                $urlPattern = (string) ($entry['url_pattern'] ?? '');
                $isActive = ($urlPattern !== '' && Request::is($urlPattern))
                    || request()->routeIs($routeName);

                $candidates[$routeName] = [
                    'id' => null,
                    'route_name' => $routeName,
                    'label' => (string) ($entry['label'] ?? $routeName),
                    'icon' => ($entry['icon'] ?? '') ?: 'fas fa-circle',
                    'url' => $url,
                    'is_active' => $isActive,
                    'is_open' => false,
                    'children' => [],
                    'ordre' => $ordre++,
                    'url_pattern' => $urlPattern,
                ];
            }
        }

        return $candidates;
    }

    protected function resolveScope(User $user): string
    {
        return $this->activeRoleService()->getActiveRole($user) ?? '_all';
    }

    /**
     * Conserve uniquement les `MAX_TRACKED_ROUTES_PER_SCOPE` routes les plus consultées / récentes.
     *
     * @param array<string, int> $scopeCounts
     * @param array<string, float|int> $scopeLastVisited
     * @return array{0: array<string, int>, 1: array<string, float|int>}
     */
    protected function pruneScopeTracking(array $scopeCounts, array $scopeLastVisited): array
    {
        $routes = array_keys($scopeCounts);

        usort($routes, static function (string $a, string $b) use ($scopeCounts, $scopeLastVisited): int {
            $countDiff = ($scopeCounts[$b] ?? 0) <=> ($scopeCounts[$a] ?? 0);
            if ($countDiff !== 0) {
                return $countDiff;
            }

            return ($scopeLastVisited[$b] ?? 0) <=> ($scopeLastVisited[$a] ?? 0);
        });

        $kept = array_slice($routes, 0, self::MAX_TRACKED_ROUTES_PER_SCOPE);
        $prunedCounts = [];
        $prunedLastVisited = [];

        foreach ($kept as $routeName) {
            $prunedCounts[$routeName] = (int) $scopeCounts[$routeName];
            if (isset($scopeLastVisited[$routeName])) {
                $prunedLastVisited[$routeName] = $scopeLastVisited[$routeName];
            }
        }

        return [$prunedCounts, $prunedLastVisited];
    }

    protected function activeRoleService(): ActiveRoleService
    {
        return $this->activeRoleService ??= app(ActiveRoleService::class);
    }

    protected function menuItemService(): MenuItemService
    {
        return $this->menuItemService ??= app(MenuItemService::class);
    }

    protected function parametreService(): UserPackageParametreService
    {
        return $this->parametreService ??= app(UserPackageParametreService::class);
    }

    protected function hasParametresTable(): bool
    {
        try {
            return Schema::hasTable('user_package_parametres');
        } catch (\Throwable) {
            return false;
        }
    }
}
