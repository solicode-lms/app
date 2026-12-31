<?php

namespace Modules\PkgConsolePilotage\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Controllers\Base\Admin3Controller;
use Modules\Core\Services\UserModelFilterService;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgConsolePilotage\Services\ConsolePilotageService;
use Modules\PkgStatistiques\Services\StatEngine;
use Modules\PkgWidgets\Services\WidgetActionAuthorizer;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * Contrôleur principal de la gestion dédiée « Console de Pilotage » (`/admin/console-pilotage`).
 * Indépendant de `WidgetUtilisateur`, consomme `PkgStatistiques` via `storage_driver: stat`.
 */
class ConsolePilotageController extends Admin3Controller
{
    public function __construct(
        protected ConsolePilotageService $consoleService,
        protected WidgetActionAuthorizer $authorizer,
        protected StatEngine $statEngine,
    ) {
        parent::__construct();
    }

    /**
     * Affiche la Console de Pilotage ActiveUI (`3` zones permanentes + Tiroir `<x-ui.drawer>` + Modale XL).
     *
     * @DynamicPermissionIgnore
     */
    public function index(Request $request)
    {
        $user = $this->resolveAuthorizedStaffUser();
        $filters = $this->resolveSharedContextFilters($request);
        $context = WidgetFilterContext::fromRequest($user, $filters);

        if ($request->wantsJson() || $request->ajax()) {
            return $this->data($request);
        }

        $snapshot = $this->consoleService->buildSnapshot($user, $context);
        $filterOptions = WidgetFilterContext::optionsForUser(
            $user,
            $context->filiereId,
            $context->groupeId,
            null
        );

        return view('PkgConsolePilotage::consolePilotage.index', [
            'snapshot' => $snapshot,
            'filterOptions' => $filterOptions,
            'initialFilters' => [
                'filiere_id' => (string) ($filters['filiere_id'] ?? ''),
                'groupe_id' => (string) ($filters['groupe_id'] ?? ''),
                'projet_id' => (string) ($filters['projet_id'] ?? ''),
            ],
        ]);
    }

    /**
     * Retourne les données JSON de la Console avec court-circuit `_known_version`.
     *
     * @DynamicPermissionIgnore
     */
    public function data(Request $request)
    {
        $user = $this->resolveAuthorizedStaffUser();
        $filters = $this->extractContextFilters($request);
        $context = WidgetFilterContext::fromRequest($user, $filters);

        $currentVersion = $this->consoleService->getVersionHash($user, $context);
        $knownVersion = trim((string) $request->query('_known_version', ''));
        if ($knownVersion !== '' && hash_equals($currentVersion, $knownVersion)) {
            return response()->json([
                'unchanged' => true,
                'version' => $currentVersion,
            ]);
        }

        return response()->json($this->consoleService->buildSnapshot($user, $context));
    }

    /**
     * Vérifie la fraîcheur via `StatVersionResolver` sans recalculer les projections.
     *
     * @DynamicPermissionIgnore
     */
    public function checkUpdates(Request $request)
    {
        $user = $this->resolveAuthorizedStaffUser();
        $filters = $this->extractContextFilters($request);
        $context = WidgetFilterContext::fromRequest($user, $filters);

        $currentVersion = $this->consoleService->getVersionHash($user, $context);
        $knownVersion = trim((string) ($request->query('_known_version') ?? $request->query('version', '')));

        return response()->json([
            'up_to_date' => $knownVersion !== '' && hash_equals($currentVersion, $knownVersion),
            'version' => $currentVersion,
        ]);
    }

    /**
     * Force l'invalidation du cache `PkgStatistiques` sur le périmètre actif.
     *
     * @DynamicPermissionIgnore
     */
    public function refreshStats(Request $request)
    {
        $user = $this->resolveAuthorizedStaffUser();
        $filters = $this->extractContextFilters($request);
        $context = WidgetFilterContext::fromRequest($user, $filters);
        $scope = $this->consoleService->buildScope($user, $context, true);

        $this->statEngine->refreshForScope($scope, ['taches', 'presences', 'seances', 'live_coding', 'accompagnements']);

        return response()->json([
            'message' => __('Données de la Console actualisées.'),
            'snapshot' => $this->consoleService->buildSnapshot($user, $context),
        ]);
    }

    /**
     * Retourne les données d'édition rapide/détaillée pour le Tiroir droit `<x-ui.drawer>`.
     *
     * @DynamicPermissionIgnore
     */
    public function drawerTask(Request $request, int $id)
    {
        $user = $this->resolveAuthorizedStaffUser();
        $payload = $this->consoleService->buildDrawerTaskPayload($user, $id);
        if ($payload === null) {
            abort(404, __('Réalisation de tâche introuvable.'));
        }

        return response()->json($payload);
    }

    protected function resolveAuthorizedStaffUser(): User
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            abort(403);
        }

        $scope = $this->authorizer->resolveDataScope($user);
        if ($scope['is_apprenant']) {
            abort(403, __('La Console de Pilotage est réservée à l\'équipe pédagogique.'));
        }

        return $user;
    }

    /**
     * Partage les filtres contexte `Filière -> Groupe -> Projet` avec `UserModelFilterService`.
     *
     * @return array<string, string>
     */
    protected function resolveSharedContextFilters(Request $request): array
    {
        $filters = $this->extractContextFilters($request);
        if (empty($filters) && Auth::check() && !$request->boolean('reset')) {
            $saved = app(UserModelFilterService::class)->getLastSavedFilter('widgetUtilisateur', 'widgetUtilisateur');
            if (is_array($saved)) {
                foreach (['filiere_id', 'groupe_id', 'projet_id'] as $key) {
                    if (!empty($saved[$key])) {
                        $filters[$key] = (string) $saved[$key];
                    }
                }
            }
        }

        return $filters;
    }

    /**
     * @return array<string, string>
     */
    protected function extractContextFilters(Request $request): array
    {
        $out = [];
        foreach (['filiere_id', 'groupe_id', 'projet_id'] as $key) {
            $val = trim((string) $request->input($key, ''));
            if ($val !== '') {
                $out[$key] = $val;
            }
        }

        return $out;
    }
}
