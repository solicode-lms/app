<?php

namespace Modules\PkgWidgets\Services;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use ReflectionMethod;
use Throwable;

/**
 * Service centralisé d'autorisation des actions et liens affichés dans les widgets du Tableau de bord.
 *
 * Unifie en un seul point :
 * 1. Le mode Aperçu Apprenant (`$isPreviewMode` : aucune mutation autorisée).
 * 2. L'isolation du rôle actif UI (`ActiveRoleService` pour les utilisateurs multi-rôles).
 * 3. Les permissions Spatie dynamiques (`CheckDynamicPermission` : `"{$method}-{$controller}"`).
 * 4. Les règles métier et de propriété des routes `@DynamicPermissionIgnore`.
 */
class WidgetActionAuthorizer
{
    /**
     * Cache par requête de la résolution contrôleur/permission des routes nommées.
     *
     * @var array<string, array{exists: bool, is_mutation: bool, ignored: bool, permission: ?string}>
     */
    private static array $routeMetaCache = [];

    protected ActiveRoleService $activeRoleService;

    public function __construct(?ActiveRoleService $activeRoleService = null)
    {
        $this->activeRoleService = $activeRoleService ?? app(ActiveRoleService::class);
    }

    /**
     * Vide le cache mémoire de résolution de routes (utile en tests PHPUnit).
     */
    public static function clearRouteMetaCache(): void
    {
        self::$routeMetaCache = [];
    }

    /**
     * Vérifie si l'utilisateur (dans son rôle actif UI) est autorisé à exécuter ou ouvrir une route nommée.
     *
     * @param array<string, mixed> $context Contexte métier optionnel (`owner_formateur_id`, `owner_apprenant_user_id`, `groupe_id`, `step_can_execute`)
     */
    public function canAccessRoute(User $user, string $routeName, array $context = [], bool $isPreviewMode = false): bool
    {
        $meta = $this->resolveRouteMeta($routeName);
        if (!$meta['exists']) {
            return false;
        }

        if ($isPreviewMode && $meta['is_mutation']) {
            return false;
        }

        if ($meta['ignored']) {
            return $this->authorizeIgnoredRoute($user, $routeName, $context, $isPreviewMode, $meta['is_mutation']);
        }

        if ($meta['permission'] === null) {
            return !$isPreviewMode || !$meta['is_mutation'];
        }

        return $this->activeRoleService->uiCan($user, $meta['permission']);
    }

    /**
     * Vérifie si une URL (interne Laravel ou externe) est autorisée pour l'utilisateur.
     */
    public function canAccessUrl(User $user, ?string $url, bool $isPreviewMode = false): bool
    {
        if (!is_string($url)) {
            return false;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || $trimmed === '#') {
            return false;
        }

        if ($this->isExternalUrl($trimmed)) {
            return true;
        }

        try {
            $request = Request::create($trimmed, 'GET');
            $matchedRoute = app('router')->getRoutes()->match($request);
        } catch (Throwable) {
            return false;
        }

        $routeName = $matchedRoute->getName();
        if (is_string($routeName) && $routeName !== '') {
            return $this->canAccessRoute($user, $routeName, [], $isPreviewMode);
        }

        $meta = $this->inspectRouteObject($matchedRoute);
        if ($meta['ignored']) {
            return !$meta['is_mutation'];
        }

        if ($meta['permission'] === null) {
            return true;
        }

        return $this->activeRoleService->uiCan($user, $meta['permission']);
    }

    /**
     * Nettoie une cellule de tableau widget selon les autorisations et le mode Aperçu.
     */
    public function sanitizeCell(mixed $cell, User $user, bool $isPreviewMode = false): mixed
    {
        if (!is_array($cell)) {
            return $cell;
        }

        $type = (string) ($cell['type'] ?? '');

        if ($type === 'action') {
            if ($isPreviewMode || empty($cell['url']) || trim((string) $cell['url']) === '#') {
                return null;
            }

            return $cell;
        }

        if ($type === 'action_dropdown') {
            $primaryUrl = $cell['primary']['url'] ?? null;
            if ($isPreviewMode || empty($primaryUrl) || trim((string) $primaryUrl) === '#') {
                return null;
            }

            if (isset($cell['items']) && is_array($cell['items'])) {
                $cell['items'] = array_values(array_filter(
                    $cell['items'],
                    static fn ($item): bool => is_array($item) && !empty($item['url']) && trim((string) $item['url']) !== '#'
                ));
            }

            return $cell;
        }

        if ($type === 'select_action') {
            if ($isPreviewMode || empty($cell['url']) || trim((string) $cell['url']) === '#') {
                $selectedValue = (string) ($cell['value'] ?? '');
                foreach (($cell['options'] ?? []) as $opt) {
                    if (is_array($opt) && (string) ($opt['id'] ?? '') === $selectedValue) {
                        return (string) ($opt['label'] ?? '—');
                    }
                }

                return (string) ($cell['empty_label'] ?? '—');
            }

            return $cell;
        }

        if ($type === 'link') {
            $url = isset($cell['url']) ? (string) $cell['url'] : '';
            if ($url === '' || $url === '#' || !$this->canAccessUrl($user, $url, $isPreviewMode)) {
                return null;
            }

            return $cell;
        }

        if ($type === 'badge' && !empty($cell['url'])) {
            $url = (string) $cell['url'];
            if (!$this->canAccessUrl($user, $url, $isPreviewMode)) {
                unset($cell['url'], $cell['external'], $cell['title']);
            }

            return $cell;
        }

        if ($type === 'actions') {
            $items = is_array($cell['items'] ?? null) ? $cell['items'] : [];
            $filtered = [];
            foreach ($items as $subItem) {
                $sanitized = $this->sanitizeCell($subItem, $user, $isPreviewMode);
                if ($sanitized !== null) {
                    $filtered[] = $sanitized;
                }
            }

            if (empty($filtered)) {
                return null;
            }

            $cell['items'] = $filtered;

            return $cell;
        }

        return $cell;
    }

    /**
     * Vérifie si un utilisateur possède un rôle dans son rôle actif UI.
     *
     * @param string|array<int, string> $roles
     */
    public function hasActiveUiRole(User $user, string|array $roles): bool
    {
        return $this->activeRoleService->hasActiveUiRole($user, $roles);
    }

    /**
     * Résout et met en cache les métadonnées de permission d'une route nommée.
     *
     * @return array{exists: bool, is_mutation: bool, ignored: bool, permission: ?string}
     */
    public function resolveRouteMeta(string $routeName): array
    {
        if (array_key_exists($routeName, self::$routeMetaCache)) {
            return self::$routeMetaCache[$routeName];
        }

        $route = app('router')->getRoutes()->getByName($routeName);
        if (!$route instanceof Route) {
            return self::$routeMetaCache[$routeName] = [
                'exists' => false,
                'is_mutation' => false,
                'ignored' => false,
                'permission' => null,
            ];
        }

        return self::$routeMetaCache[$routeName] = $this->inspectRouteObject($route);
    }

    /**
     * @return array{exists: bool, is_mutation: bool, ignored: bool, permission: ?string}
     */
    protected function inspectRouteObject(Route $route): array
    {
        $methods = array_map('strtoupper', $route->methods());
        $isMutation = !empty(array_intersect($methods, ['POST', 'PUT', 'PATCH', 'DELETE']));

        $actionName = $route->getActionName();
        if (!is_string($actionName) || !str_contains($actionName, '@')) {
            return [
                'exists' => true,
                'is_mutation' => $isMutation,
                'ignored' => false,
                'permission' => null,
            ];
        }

        [$controllerClass, $method] = explode('@', $actionName, 2);
        $ignored = $this->hasDynamicPermissionIgnoreAnnotation($controllerClass, $method);

        if ($ignored) {
            return [
                'exists' => true,
                'is_mutation' => $isMutation,
                'ignored' => true,
                'permission' => null,
            ];
        }

        $controllerBase = class_basename($controllerClass);
        $controllerSlug = lcfirst((string) preg_replace('/Controller$/', '', $controllerBase));

        return [
            'exists' => true,
            'is_mutation' => $isMutation,
            'ignored' => false,
            'permission' => "{$method}-{$controllerSlug}",
        ];
    }

    protected function hasDynamicPermissionIgnoreAnnotation(string $controllerClass, string $method): bool
    {
        try {
            $reflection = new ReflectionMethod($controllerClass, $method);
            $docComment = $reflection->getDocComment();

            return is_string($docComment) && str_contains($docComment, '@DynamicPermissionIgnore');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Matrice centralisée des autorisations pour les routes marquées `@DynamicPermissionIgnore`.
     *
     * @param array<string, mixed> $context
     */
    protected function authorizeIgnoredRoute(
        User $user,
        string $routeName,
        array $context,
        bool $isPreviewMode,
        bool $isMutation
    ): bool {
        if ($isPreviewMode && $isMutation) {
            return false;
        }

        $ownerFormateurId = isset($context['owner_formateur_id']) && $context['owner_formateur_id'] !== null
            ? (int) $context['owner_formateur_id']
            : null;
        $ownerApprenantUserId = isset($context['owner_apprenant_user_id']) && $context['owner_apprenant_user_id'] !== null
            ? (int) $context['owner_apprenant_user_id']
            : null;

        return match ($routeName) {
            // --- PkgAbsences : Séances & Présences ---
            'seanceFormations.validerConfirmes',
            'seanceFormations.cloturer',
            'seanceFormations.marquerTousPresents',
            'seanceFormations.reouvrir' => $this->canManageSeanceFormation($user, $ownerFormateurId),

            // --- PkgRealisationTache : Actions Formateur / Évaluateur ---
            'realisationTaches.validerDepuisWidget',
            'realisationTaches.marquerAccompagne',
            'realisationTaches.reouvrirAccompagne',
            'realisationTaches.mettreEnCoursDepuisWidget',
            'realisationTaches.mettreEnPauseDepuisWidget',
            'realisationTaches.validerLiveCodingTutoriel',
            'realisationTaches.autoriserParallele',
            'realisationTaches.validerPairsPostLiveCoding' => $this->canActOnRealisationTacheAsStaff($user, $ownerFormateurId),

            // --- PkgRealisationTache : Actions Apprenant (ou Formateur propriétaire / root) ---
            'realisationTaches.demanderAideRemediation',
            'realisationTaches.reprendreDepuisBesoinAide',
            'realisationTaches.reprendreDepuisAbsent',
            'realisationTaches.changerEtatDepuisWidget' => $this->canActOnRealisationTacheAsLearnerOrStaff(
                $user,
                $ownerApprenantUserId,
                $ownerFormateurId
            ),

            // --- PkgRealisationTache : Pilotage Live Coding sur TacheAffectation ---
            'tacheAffectations.updateSeuilLiveCoding',
            'tacheAffectations.liveCodingAction' => $this->canActOnTacheAffectation($user, $ownerFormateurId),

            // --- PkgSessions : Validation & Workflow SessionFormation ---
            'sessionFormations.toggleSessionValidation' => $this->canMutateSessionValidation($user, $context),
            'sessionFormations.setSeuilValidation',
            'workflowValidationSessions.proposer' => $this->canMutateSessionValidation($user, []),
            'sessionFormations.tutorielsValidation' => $this->hasActiveUiRole($user, [
                'root',
                Role::FORMATEUR_ROLE,
                Role::ADMIN_FORMATEUR_ROLE,
                Role::RESPONSABLE_FORMATION_ROLE,
            ]),

            // --- PkgNotification : Discussions temps réel ---
            'discussions.workspace' => $this->hasActiveUiRole($user, [
                'root',
                Role::FORMATEUR_ROLE,
                Role::ADMIN_FORMATEUR_ROLE,
                Role::RESPONSABLE_FORMATION_ROLE,
                Role::APPRENANT_ROLE,
            ]),

            // --- PkgWidgets : Configuration Tableau de bord Apprenant par groupe ---
            'widgetUtilisateurs.groupeDashboard.index',
            'widgetUtilisateurs.groupeDashboard.projetActif',
            'widgetUtilisateurs.groupeDashboard.notificationSound',
            'widgetUtilisateurs.groupeDashboard.widgetRule' => !$isPreviewMode
                && $this->canManageGroupeDashboard($user, isset($context['groupe_id']) ? (int) $context['groupe_id'] : null),

            // --- PkgWidgets : Préférences personnelles du tableau de bord ---
            'widgetUtilisateurs.savePreference',
            'widgetUtilisateurs.reorder',
            'widgetUtilisateurs.resetPreferences',
            'widgetUtilisateurs.saveDashboardSettings' => !$isPreviewMode
                && $this->activeRoleService->uiCan($user, 'index-widgetUtilisateur'),

            // --- PkgTableauBord : Interventions & Détails indicateurs ---
            'admin.PkgTableauBord.indicateurs.file-attente.appeler',
            'intervention.cloturer-live-coding' => $this->hasActiveUiRole($user, [
                'root',
                Role::FORMATEUR_ROLE,
                Role::ADMIN_FORMATEUR_ROLE,
            ]),

            default => $this->authorizeFallbackIgnoredRoute($user, $routeName, $isMutation),
        };
    }

    protected function canManageSeanceFormation(User $user, ?int $ownerFormateurId): bool
    {
        if ($this->hasActiveUiRole($user, ['root', Role::SURVEILLANT_GENERAL_ROLE])) {
            return true;
        }

        if (!$this->hasActiveUiRole($user, [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE])) {
            return false;
        }

        if (!$this->activeRoleService->uiCan($user, 'update-seanceFormation')) {
            return false;
        }

        $formateurId = $user->formateur?->id;
        if (!$formateurId) {
            return false;
        }

        return $ownerFormateurId === null || (int) $formateurId === $ownerFormateurId;
    }

    protected function canActOnRealisationTacheAsStaff(User $user, ?int $ownerFormateurId): bool
    {
        if ($this->hasActiveUiRole($user, ['root', Role::EVALUATEUR_ROLE])) {
            return true;
        }

        if (!$this->hasActiveUiRole($user, [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE])) {
            return false;
        }

        if (!$this->activeRoleService->uiCan($user, 'update-realisationTache')) {
            return false;
        }

        $formateurId = $user->formateur?->id;
        if (!$formateurId) {
            return false;
        }

        return $ownerFormateurId === null || (int) $formateurId === $ownerFormateurId;
    }

    protected function canActOnRealisationTacheAsLearnerOrStaff(
        User $user,
        ?int $ownerApprenantUserId,
        ?int $ownerFormateurId
    ): bool {
        if ($this->hasActiveUiRole($user, Role::APPRENANT_ROLE)) {
            if ($ownerApprenantUserId === null || $ownerApprenantUserId === (int) $user->id) {
                return true;
            }
        }

        return $this->canActOnRealisationTacheAsStaff($user, $ownerFormateurId);
    }

    protected function canActOnTacheAffectation(User $user, ?int $ownerFormateurId): bool
    {
        if ($this->hasActiveUiRole($user, ['root', Role::EVALUATEUR_ROLE])) {
            return true;
        }

        if (!$this->hasActiveUiRole($user, [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE])) {
            return false;
        }

        if (!$this->activeRoleService->uiCan($user, 'update-tacheAffectation')) {
            return false;
        }

        $formateurId = $user->formateur?->id;
        if (!$formateurId) {
            return false;
        }

        return $ownerFormateurId === null || (int) $formateurId === $ownerFormateurId;
    }

    /**
     * @param array<string, mixed> $context
     */
    protected function canMutateSessionValidation(User $user, array $context): bool
    {
        if (array_key_exists('step_can_execute', $context) && !$context['step_can_execute']) {
            return false;
        }

        return $this->hasActiveUiRole($user, [
            'root',
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
        ]);
    }

    protected function canManageGroupeDashboard(User $user, ?int $groupeId): bool
    {
        $service = app(GroupeDashboardConfigService::class);
        if (!$service->canManageDashboardConfig($user)) {
            return false;
        }

        if ($groupeId !== null) {
            return $service->canManageGroupe($user, $groupeId);
        }

        return true;
    }

    protected function authorizeFallbackIgnoredRoute(User $user, string $routeName, bool $isMutation): bool
    {
        // Pages de détail des indicateurs de recherche (GET) : contrôlées par le widget lui-même
        if (!$isMutation && str_starts_with($routeName, 'admin.PkgTableauBord.indicateurs.')) {
            return true;
        }

        if (!$isMutation) {
            return $this->hasActiveUiRole($user, 'root');
        }

        return $this->hasActiveUiRole($user, 'root');
    }

    protected function isExternalUrl(string $url): bool
    {
        if (!preg_match('#^https?://#i', $url)) {
            return false;
        }

        $urlHost = strtolower((string) (parse_url($url, PHP_URL_HOST) ?? ''));
        if ($urlHost === '') {
            return false;
        }

        $appHost = strtolower((string) (parse_url((string) config('app.url'), PHP_URL_HOST) ?? ''));
        $reqHost = '';
        try {
            $reqHost = strtolower((string) request()->getHost());
        } catch (Throwable) {
        }

        return $urlHost !== $appHost && ($reqHost === '' || $urlHost !== $reqHost);
    }
}
