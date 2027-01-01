<?php

namespace Modules\PkgConsolePilotage\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Controllers\Base\Admin3Controller;
use Modules\Core\Services\UserModelFilterService;
use Modules\Core\Services\UserPackageParametreService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgConsolePilotage\Services\ConsolePilotageService;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgStatistiques\Services\StatEngine;
use Modules\PkgWidgets\Services\WidgetActionAuthorizer;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;

/**
 * Contrôleur principal de la gestion dédiée « Console de Pilotage » (`/admin/console-pilotage`).
 * Indépendant de `WidgetUtilisateur`, consomme `PkgStatistiques` via `storage_driver: stat`.
 */
class ConsolePilotageController extends Admin3Controller
{
    public const FILTER_MODEL_KEY = 'consolePilotage';
    public const PREF_PACKAGE = 'PkgConsolePilotage';

    public function __construct(
        protected ConsolePilotageService $consoleService,
        protected WidgetActionAuthorizer $authorizer,
        protected StatEngine $statEngine,
    ) {
        parent::__construct();
    }

    /**
     * Affiche la Console de Pilotage ActiveUI (`3` zones permanentes + Tiroir `<x-ui.drawer>` + Modales CRUD V3 natives).
     *
     * @DynamicPermissionIgnore
     */
    public function index(Request $request)
    {
        $user = $this->resolveAuthorizedStaffUser();
        [$filters, $isFilterPinned] = $this->resolveContextFiltersWithPinState($request);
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

        $savedPrefs = app(UserPackageParametreService::class)->getParametres($user->id, self::PREF_PACKAGE);
        $initialUiPrefs = $this->normalizeUiPreferences($savedPrefs);

        return view('PkgConsolePilotage::consolePilotage.index', array_merge([
            'snapshot' => $snapshot,
            'filterOptions' => $filterOptions,
            'initialFilters' => [
                'filiere_id' => (string) ($filters['filiere_id'] ?? ''),
                'groupe_id' => (string) ($filters['groupe_id'] ?? ''),
                'projet_id' => (string) ($filters['projet_id'] ?? ''),
            ],
            'isFilterPinned' => $isFilterPinned,
            'initialUiPrefs' => $initialUiPrefs,
        ], $this->embeddedCrudViewData($user)));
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
     * Enregistre en base les préférences UI de la Console (ex. `urgences_only`, `right_panel_hidden`, `tab_views`).
     *
     * @DynamicPermissionIgnore
     */
    public function savePreferences(Request $request)
    {
        $user = $this->resolveAuthorizedStaffUser();
        $validated = $request->validate([
            'urgences_only' => ['nullable', 'boolean'],
            'right_panel_hidden' => ['nullable', 'boolean'],
            'activite_view' => ['nullable', 'string', 'in:avatar,classe,table'],
            'activite_group_by' => ['nullable', 'string', 'in:tutoriel,etat,parcours,situation,groupe,none'],
            'encadrement_group_by' => ['nullable', 'string', 'in:etat,tutoriel,parcours,groupe,none'],
            'tab_views' => ['nullable', 'array'],
            'tab_views.activite' => ['nullable', 'string', 'in:avatar,classe,table'],
            'tab_views.aide' => ['nullable', 'string', 'in:avatar,classe,table'],
            'tab_views.encadrement' => ['nullable', 'string', 'in:avatar,classe,table'],
            'tab_views.validation' => ['nullable', 'string', 'in:avatar,classe,table'],
            'tab_views.assiduite' => ['nullable', 'string', 'in:classe,table'],
        ]);

        $service = app(UserPackageParametreService::class);
        $existing = $service->getParametres($user->id, self::PREF_PACKAGE);
        $currentNormalized = $this->normalizeUiPreferences($existing);

        $updates = [];
        if (array_key_exists('urgences_only', $validated) && $validated['urgences_only'] !== null) {
            $updates['urgences_only'] = (bool) $validated['urgences_only'];
        }
        if (array_key_exists('right_panel_hidden', $validated) && $validated['right_panel_hidden'] !== null) {
            $updates['right_panel_hidden'] = (bool) $validated['right_panel_hidden'];
        }
        if (array_key_exists('activite_group_by', $validated) && $validated['activite_group_by'] !== null) {
            $updates['activite_group_by'] = (string) $validated['activite_group_by'];
        }
        if (array_key_exists('encadrement_group_by', $validated) && $validated['encadrement_group_by'] !== null) {
            $updates['encadrement_group_by'] = (string) $validated['encadrement_group_by'];
        }

        $nextTabViews = $currentNormalized['tab_views'];
        $tabViewsChanged = false;
        if (array_key_exists('activite_view', $validated) && $validated['activite_view'] !== null) {
            $nextTabViews['activite'] = (string) $validated['activite_view'];
            $updates['activite_view'] = (string) $validated['activite_view'];
            $tabViewsChanged = true;
        }
        if (!empty($validated['tab_views']) && is_array($validated['tab_views'])) {
            foreach (['activite', 'aide', 'encadrement', 'validation', 'assiduite'] as $tabKey) {
                $allowed = $tabKey === 'assiduite' ? ['classe', 'table'] : ['avatar', 'classe', 'table'];
                if (isset($validated['tab_views'][$tabKey]) && in_array($validated['tab_views'][$tabKey], $allowed, true)) {
                    $nextTabViews[$tabKey] = (string) $validated['tab_views'][$tabKey];
                    $tabViewsChanged = true;
                }
            }
        }
        if ($tabViewsChanged) {
            $updates['tab_views'] = $nextTabViews;
            $updates['activite_view'] = $nextTabViews['activite'];
        }

        if (!empty($updates)) {
            $service->setParametres($user->id, self::PREF_PACKAGE, $updates);
        }

        $saved = $service->getParametres($user->id, self::PREF_PACKAGE);

        return response()->json([
            'success' => true,
            'preferences' => $this->normalizeUiPreferences($saved),
        ]);
    }

    /**
     * Normalise les préférences UI persistées pour la Console (dont `tab_views` indépendant par onglet).
     *
     * @param  array<string, mixed>  $saved
     * @return array<string, mixed>
     */
    protected function normalizeUiPreferences(array $saved): array
    {
        $savedActiviteView = (string) ($saved['activite_view'] ?? 'classe');
        $fallbackActiviteView = in_array($savedActiviteView, ['avatar', 'classe', 'table'], true) ? $savedActiviteView : 'classe';
        $rawTabViews = is_array($saved['tab_views'] ?? null) ? $saved['tab_views'] : [];

        $defaults = [
            'activite' => $fallbackActiviteView,
            'aide' => 'classe',
            'encadrement' => 'classe',
            'prototype' => 'classe',
            'realisation' => 'classe',
            'validation' => 'table',
            'assiduite' => 'classe',
        ];
        $tabViews = [];
        foreach ($defaults as $key => $defaultVal) {
            $candidate = isset($rawTabViews[$key]) ? (string) $rawTabViews[$key] : $defaultVal;
            $allowed = $key === 'assiduite' ? ['classe', 'table'] : ['avatar', 'classe', 'table'];
            $tabViews[$key] = in_array($candidate, $allowed, true) ? $candidate : $defaultVal;
        }

        $savedGroupBy = (string) ($saved['activite_group_by'] ?? 'tutoriel');
        $savedEncGroupBy = (string) ($saved['encadrement_group_by'] ?? 'etat');

        return [
            'urgences_only' => (bool) ($saved['urgences_only'] ?? false),
            'right_panel_hidden' => (bool) ($saved['right_panel_hidden'] ?? false),
            'activite_view' => $tabViews['activite'],
            'tab_views' => $tabViews,
            'activite_group_by' => in_array($savedGroupBy, ['tutoriel', 'etat', 'parcours', 'situation', 'groupe', 'none'], true) ? $savedGroupBy : 'tutoriel',
            'encadrement_group_by' => in_array($savedEncGroupBy, ['etat', 'tutoriel', 'parcours', 'groupe', 'none'], true) ? $savedEncGroupBy : 'etat',
        ];
    }

    /**
     * Retourne la progression APC réelle d'un apprenant (lazy-load onglet Compétences du panneau droit).
     *
     * @DynamicPermissionIgnore
     */
    public function apprenantCompetences(Request $request, int $id)
    {
        $user = $this->resolveAuthorizedStaffUser();
        $projetId = $request->filled('projet_id') && is_numeric($request->input('projet_id'))
            ? (int) $request->input('projet_id')
            : null;

        return response()->json(
            $this->consoleService->buildStudentCompetencesPayload($user, $id, $projetId)
        );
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
     * Résout les filtres contexte (`Filière -> Groupe -> Projet`) et leur état fixé en base (`user_model_filters`).
     *
     * @return array{0: array<string, string>, 1: bool}
     */
    protected function resolveContextFiltersWithPinState(Request $request): array
    {
        $filters = $this->extractContextFilters($request);
        $filterService = app(UserModelFilterService::class);
        $saved = Auth::check()
            ? $filterService->getLastSavedFilter(self::FILTER_MODEL_KEY, self::FILTER_MODEL_KEY)
            : null;
        $isFilterPinned = is_array($saved) && !empty($saved);

        if (empty($filters) && $isFilterPinned && !$request->boolean('reset')) {
            foreach (['filiere_id', 'groupe_id', 'projet_id'] as $key) {
                if (!empty($saved[$key])) {
                    $filters[$key] = (string) $saved[$key];
                }
            }
        }

        return [$filters, $isFilterPinned];
    }

    /**
     * Charge uniquement les collections légères et permissions nécessaires aux `3` modales CRUD V3 natives
     * (`RealisationTache`, `SuiviAccompagnement`, `Presence`) sans aucun `<iframe>`.
     *
     * @return array<string, mixed>
     */
    protected function embeddedCrudViewData(User $user): array
    {
        $rtService = app(RealisationTacheService::class);
        $taches = Tache::withScope(
            static fn () => Tache::query()
                ->with(['projet' => static fn ($q) => $q->setEagerLoads([])->select(['id', 'formateur_id'])])
                ->orderBy('ordre')
                ->get(['id', 'titre', 'priorite', 'ordre', 'is_live_coding_task', 'note', 'projet_id'])
        );

        $tachesMeta = $taches->mapWithKeys(static fn ($tache) => [
            (string) $tache->id => [
                'is_live_coding_task' => (bool) ($tache->is_live_coding_task ?? false),
                'note' => $tache->note !== null ? (float) $tache->note : null,
                'formateur_id' => $tache->projet?->formateur_id ? (int) $tache->projet->formateur_id : null,
            ],
        ])->all();

        $rtPerms = $this->buildCrudPermissions($user, 'realisationTache');
        $rtPerms['indexLivrablesRealisation'] = $user->can('index-livrablesRealisation');
        $rtPerms['createLivrablesRealisation'] = $user->can('create-livrablesRealisation');
        $rtPerms['editLivrablesRealisation'] = $user->can('edit-livrablesRealisation');
        $rtPerms['destroyLivrablesRealisation'] = $user->can('destroy-livrablesRealisation');
        $rtPerms['showProjet'] = $user->can('show-projet');

        return [
            'taches' => $taches,
            'tachesMeta' => $tachesMeta,
            'etatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'workflowTachesList' => WorkflowTache::with('sysColor')->orderBy('ordre')->get(),
            'etatsByFormateurAndWorkflow' => $rtService->loadEtatsByFormateurAndWorkflow(),
            'etatsByFormateur' => $rtService->loadEtatsByFormateur(),
            'affectationFormateurMap' => $rtService->getAffectationFormateurMap(),
            'defaultFilterFormateurId' => $rtService->resolveDefaultFilterFormateurId(),
            'realisationTacheFilters' => $rtService->getFieldsFilterable(),
            'isEvaluateur' => (bool) $user->hasRole(Role::EVALUATEUR_ROLE),
            'realisationProjets' => app(RealisationProjetService::class)->allForSelect(),
            'tacheAffectations' => collect(),
            'livrables' => app(LivrableService::class)->allForSelect(),
            'realisationTaches' => collect(),
            'seanceFormations' => collect(),
            'apprenants' => collect(),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'formateurs' => Formateur::query()->orderBy('nom')->get(['id', 'nom', 'prenom']),
            'realisationTachePermissions' => $rtPerms,
            'livrablesRealisationPermissions' => $this->buildCrudPermissions($user, 'livrablesRealisation'),
            'historiqueRealisationTachePermissions' => $this->buildCrudPermissions($user, 'historiqueRealisationTache'),
            'suiviAccompagnementPermissions' => $this->buildCrudPermissions($user, 'suiviAccompagnement'),
            'presencePermissions' => $this->buildCrudPermissions($user, 'presence'),
        ];
    }

    /**
     * @return array<string, bool>
     */
    protected function buildCrudPermissions(User $user, string $entitySlug): array
    {
        return [
            'index' => $user->can("index-{$entitySlug}"),
            'show' => $user->can("show-{$entitySlug}"),
            'create' => $user->can("create-{$entitySlug}"),
            'edit' => $user->can("edit-{$entitySlug}"),
            'update' => $user->can("edit-{$entitySlug}"),
            'destroy' => $user->can("destroy-{$entitySlug}"),
            'delete' => $user->can("destroy-{$entitySlug}"),
            'export' => $user->can("export-{$entitySlug}"),
            'import' => $user->can("import-{$entitySlug}"),
        ];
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
