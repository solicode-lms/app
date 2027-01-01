<?php

namespace Modules\PkgRealisationTache\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\UserModelFilterService;
use Modules\Core\Services\UserPackageParametreService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Controllers\Base\BaseRealisationTacheController;
use Modules\PkgRealisationTache\Models\CommentaireRealisationTache;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\CommentaireRealisationTacheService;
use Modules\PkgRealisationTache\Services\SituationPedagogiqueService;

/**
 * Contrôleur applicatif RealisationTache — architecture V3 stateless (`CrudController`).
 *
 * @gapp-version V3
 */
class RealisationTacheController extends BaseRealisationTacheController
{
    public const VIEW_PREF_PACKAGE = 'PkgRealisationTache';
    public const VIEW_PREF_KEY = 'realisation_tache_view_type';

    protected array $filterableFields = ['tache_id', 'etat_realisation_tache_id', 'realisation_projet_id', 'tache_affectation_id', 'is_rattrapage'];
    protected array $booleanFields = ['is_live_coding', 'is_rattrapage'];
    protected array $defaultFormValues = [
        'tache_id' => '',
        'etat_realisation_tache_id' => '',
        'remarque_evaluateur' => '',
        'note' => '',
        'is_live_coding' => false,
        'is_rattrapage' => false,
        'remarques_formateur' => '',
        'remarques_apprenant' => '',
    ];

    public function index(Request $request)
    {
        $user = Auth::user();
        $isPureEvaluateur = $this->isPureEvaluateur($user);
        $isKanbanApprenantOnly = $this->isKanbanApprenantOnly($user);
        $fallbackViewType = $isPureEvaluateur ? 'table-evaluation' : 'table';

        if (!$request->query->has('view_type')) {
            $savedViewType = $user
                ? app(UserPackageParametreService::class)->getParametre(
                    $user->id,
                    self::VIEW_PREF_PACKAGE,
                    self::VIEW_PREF_KEY
                )
                : null;

            if (is_string($savedViewType) && in_array($savedViewType, ['table', 'kanban', 'table-evaluation'], true)) {
                $request->query->set('view_type', $savedViewType);
            } elseif ($isPureEvaluateur) {
                $request->query->set('view_type', 'table-evaluation');
            }
        }

        if (!$request->query->has('sort')) {
            $request->query->set('sort', 'tache_ordre');
        }
        if (!$request->query->has('dir') && $request->query('sort', 'tache_ordre') === 'tache_ordre') {
            $request->query->set('dir', 'asc');
        }

        $extractedFilters = $this->extractIndexFilters($request);

        if ((string) $request->query('view_type', '') === 'kanban' && !$isKanbanApprenantOnly) {
            $hasKanbanScopeFilter = !empty($extractedFilters['tache_id'])
                || !empty($extractedFilters['RealisationProjet.Apprenant_id'])
                || !empty($extractedFilters['realisation_projet_id']);
            $isAjax = $request->wantsJson() || $request->ajax();
            if (
                !$hasKanbanScopeFilter
                && !$isAjax
                && $user
                && empty($extractedFilters)
                && trim((string) $request->query('search', '')) === ''
                && !$request->boolean('reset')
            ) {
                $modelKey = $this->entitySlug ?: class_basename($this->service);
                $contextKey = (string) $request->query('channel', $modelKey ?: 'default');
                $saved = app(UserModelFilterService::class)->getLastSavedFilter($contextKey, $modelKey);
                $hasKanbanScopeFilter = !empty($saved['tache_id'])
                    || !empty($saved['RealisationProjet.Apprenant_id'])
                    || !empty($saved['realisation_projet_id']);
            }

            if (!$hasKanbanScopeFilter) {
                $request->query->set('view_type', $fallbackViewType);
            }
        }

        $this->realisationTacheService->setUnlimitedPagination((string) $request->query('view_type', '') === 'kanban');
        $this->realisationTacheService->setActiveFilters($extractedFilters);

        $response = parent::index($request);

        if ($response instanceof View) {
            $response->with('realisationTaches_data', $this->realisationTacheService->getLastPaginator());
        }

        return $response;
    }

    protected function extractPerPage(Request $request, int $default = 25): int
    {
        if ((string) $request->query('view_type', '') === 'kanban') {
            return 1000;
        }

        return parent::extractPerPage($request, $default);
    }

    /**
     * Enregistre le mode d'affichage préféré de l'utilisateur en base (table / kanban / table-evaluation).
     *
     * @DynamicPermissionIgnore
     */
    public function saveViewPreference(Request $request): JsonResponse
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $validated = $request->validate([
            'view_type' => ['required', 'string', 'in:table,kanban,table-evaluation'],
        ]);

        app(UserPackageParametreService::class)->setParametres(
            $user->id,
            self::VIEW_PREF_PACKAGE,
            [self::VIEW_PREF_KEY => $validated['view_type']]
        );

        return response()->json([
            'success' => true,
            'view_type' => $validated['view_type'],
        ]);
    }

    /**
     * Détermine si l'utilisateur agit en UI uniquement en tant qu'apprenant
     * (sans rôle actif formateur, admin-formateur, admin, root ni évaluateur).
     */
    protected function isKanbanApprenantOnly(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $activeRoleService = app(ActiveRoleService::class);
        $isApprenant = $activeRoleService->hasActiveUiRole($user, Role::APPRENANT_ROLE);
        $hasPrivilegedOrEvaluateur = $activeRoleService->hasActiveUiRole($user, [
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            Role::RESPONSABLE_FORMATION_ROLE,
            'root',
            Role::EVALUATEUR_ROLE,
        ]);

        return $isApprenant && !$hasPrivilegedOrEvaluateur;
    }

    /**
     * Détermine si l'utilisateur agit en UI en tant qu'évaluateur pur (sans rôle formateur/admin).
     */
    protected function isPureEvaluateur(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $activeRoleService = app(ActiveRoleService::class);

        return $activeRoleService->hasActiveUiRole($user, Role::EVALUATEUR_ROLE)
            && !$activeRoleService->hasActiveUiRole($user, [
                Role::FORMATEUR_ROLE,
                Role::ADMIN_FORMATEUR_ROLE,
                Role::RESPONSABLE_FORMATION_ROLE,
                'root',
            ]);
    }

    /**
     * Étend les permissions avec l'accès à `livrablesRealisations` et `projets` pour les actions tableau/évaluation.
     *
     * @return array<string, bool>
     */
    protected function buildEntityPermissions(string $entitySlug): array
    {
        $permissions = parent::buildEntityPermissions($entitySlug);
        $user = Auth::user();
        $permissions['indexLivrablesRealisation'] = (bool) ($user && $user->can('index-livrablesRealisation'));
        $permissions['createLivrablesRealisation'] = (bool) ($user && $user->can('create-livrablesRealisation'));
        $permissions['editLivrablesRealisation'] = (bool) ($user && $user->can('edit-livrablesRealisation'));
        $permissions['destroyLivrablesRealisation'] = (bool) ($user && $user->can('destroy-livrablesRealisation'));
        $permissions['showProjet'] = (bool) ($user && $user->can('show-projet'));

        return $permissions;
    }

    /**
     * Injecte uniquement les collections légères nécessaires à la vue index V3
     * (sans appeler `parent::indexViewData()` qui chargeait 17 000+ `realisation_taches` et `realisation_projets`).
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        $taches = Tache::withScope(
            static fn () => Tache::query()
                ->with([
                    'projet' => static fn ($q) => $q->setEagerLoads([])->select(['id', 'formateur_id']),
                    'phaseEvaluation' => static fn ($q) => $q->setEagerLoads([])->select(['id', 'code']),
                ])
                ->orderBy('ordre')
                ->get(['id', 'titre', 'priorite', 'ordre', 'is_live_coding_task', 'note', 'projet_id', 'phase_evaluation_id'])
        );

        $etatRealisationTaches = EtatRealisationTache::with('sysColor')->orderBy('ordre')->get();
        $workflowTachesList = WorkflowTache::with('sysColor')->orderBy('ordre')->get();
        $etatsByFormateurAndWorkflow = $this->realisationTacheService->loadEtatsByFormateurAndWorkflow();
        $etatsByFormateur = $this->realisationTacheService->loadEtatsByFormateur();

        $tachesMeta = $taches->mapWithKeys(static fn ($tache) => [
            (string) $tache->id => [
                'is_live_coding_task' => (bool) ($tache->is_live_coding_task ?? false),
                'phase_code' => $tache->phaseEvaluation?->code,
                'note' => $tache->note !== null ? (float) $tache->note : null,
                'formateur_id' => $tache->projet?->formateur_id ? (int) $tache->projet->formateur_id : null,
            ],
        ])->all();

        $user = Auth::user();
        $isEvaluateur = (bool) ($user && $user->hasRole(Role::EVALUATEUR_ROLE));
        $inactiviteData = $this->realisationTacheService->getLastInactiviteData();

        return [
            'taches' => $taches,
            'etatRealisationTaches' => $etatRealisationTaches,
            'realisationProjets' => app(RealisationProjetService::class)->allForSelect(),
            'livrables' => app(LivrableService::class)->allForSelect(),
            'livrablesRealisationPermissions' => $this->buildEntityPermissions('livrablesRealisation'),
            'tacheAffectations' => collect(),
            'realisationTaches' => collect(),
            'users' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
            'historiqueRealisationTachePermissions' => $this->buildEntityPermissions('historiqueRealisationTache'),
            'realisationUas' => collect(),
            'reponseQcms' => collect(),
            'realisationUaProjetPermissions' => $this->buildEntityPermissions('realisationUaProjet'),
            'realisationUaPrototypePermissions' => $this->buildEntityPermissions('realisationUaPrototype'),
            'workflowTachesList' => $workflowTachesList,
            'etatsByFormateurAndWorkflow' => $etatsByFormateurAndWorkflow,
            'etatsByFormateur' => $etatsByFormateur,
            'affectationFormateurMap' => $this->realisationTacheService->getAffectationFormateurMap(),
            'defaultFilterFormateurId' => $this->realisationTacheService->resolveDefaultFilterFormateurId(),
            'isEvaluateur' => $isEvaluateur,
            'isKanbanApprenantOnly' => $this->isKanbanApprenantOnly($user),
            'kanbanFallbackViewType' => $this->isPureEvaluateur($user) ? 'table-evaluation' : 'table',
            'tachesMeta' => $tachesMeta,
            'defaultSort' => 'tache_ordre',
            'defaultDir' => 'asc',
            'reloadOnViewTypeChange' => false,
            'inactiviteResume' => $inactiviteData['resume'] ?? null,
            'inactiviteSeanceNom' => $inactiviteData['seance_nom'] ?? null,
        ];
    }

    /**
     * Résout aussi le libellé lisible du filtre URL `realisation_projet_id` (non affiché dans la barre de filtres).
     *
     * @param array<int, array<string, mixed>> $entityFilters
     * @param array<string, mixed> $activeFilters
     * @return array<string, string>
     */
    protected function buildInitialFilterLabels(array $entityFilters, array $activeFilters): array
    {
        $labels = parent::buildInitialFilterLabels($entityFilters, $activeFilters);

        $rpId = $activeFilters['realisation_projet_id'] ?? null;
        if (empty($labels['realisation_projet_id']) && !empty($rpId) && is_numeric($rpId)) {
            $rp = \Modules\PkgRealisationProjets\Models\RealisationProjet::query()
                ->setEagerLoads([])
                ->with(['affectationProjet.projet:id,titre', 'apprenant:id,nom,prenom'])
                ->find((int) $rpId);

            if ($rp) {
                $label = trim((string) $rp);
                if ($label === '') {
                    $label = trim(($rp->affectationProjet?->projet?->titre ?? '') . ' - ' . ($rp->apprenant?->nom ?? ''));
                }
                if ($label !== '') {
                    $labels['realisation_projet_id'] = $label;
                }
            }
        }

        return $labels;
    }

    /**
     * Extrait les filtres V3 (`filters[...]`, paramètres plats) ainsi que les liens historiques V1 (`filter.realisationTache.*`).
     *
     * @return array<string, mixed>
     */
    protected function extractIndexFilters(Request $request): array
    {
        $filters = parent::extractIndexFilters($request);

        $canonicalAliases = [
            'situation_pedagogique' => 'situation_pedagogique',
            'custom_etats' => 'custom_etats',
            'tache_id' => 'tache_id',
            'etat_realisation_tache_id' => 'etat_realisation_tache_id',
            'realisation_projet_id' => 'realisation_projet_id',
            'tache_affectation_id' => 'tache_affectation_id',
            'equipe_projet_id' => 'tache.equipe_projet_id',
            'tache.equipe_projet_id' => 'tache.equipe_projet_id',
            'tache_equipe_projet_id' => 'tache.equipe_projet_id',
            'RealisationProjet.Affectation_projet_id' => 'RealisationProjet.Affectation_projet_id',
            'RealisationProjet_Affectation_projet_id' => 'RealisationProjet.Affectation_projet_id',
            'RealisationProjet.AffectationProjet.Groupe.Filiere_id' => 'RealisationProjet.AffectationProjet.Groupe.Filiere_id',
            'RealisationProjet_AffectationProjet_Groupe_Filiere_id' => 'RealisationProjet.AffectationProjet.Groupe.Filiere_id',
            'RealisationProjet.AffectationProjet.Groupe_id' => 'RealisationProjet.AffectationProjet.Groupe_id',
            'RealisationProjet_AffectationProjet_Groupe_id' => 'RealisationProjet.AffectationProjet.Groupe_id',
            'RealisationProjet.Apprenant_id' => 'RealisationProjet.Apprenant_id',
            'RealisationProjet_Apprenant_id' => 'RealisationProjet.Apprenant_id',
            'etatRealisationTache.WorkflowTache.Code' => 'etatRealisationTache.WorkflowTache.Code',
            'etatRealisationTache_WorkflowTache_Code' => 'etatRealisationTache.WorkflowTache.Code',
        ];

        $rawQueryPairs = [];
        $rawQueryString = (string) $request->getQueryString();
        if ($rawQueryString !== '') {
            foreach (explode('&', $rawQueryString) as $pair) {
                if ($pair === '') {
                    continue;
                }
                [$rawK, $rawV] = array_pad(explode('=', $pair, 2), 2, '');
                $decodedK = urldecode($rawK);
                $decodedV = urldecode($rawV);
                if ($decodedV !== '') {
                    $rawQueryPairs[$decodedK] = $decodedV;
                }
            }
        }

        $candidates = array_merge($request->query(), $rawQueryPairs);
        foreach ($candidates as $key => $value) {
            if ($value === '' || $value === null || !is_string($key)) {
                continue;
            }

            if (str_starts_with($key, 'filter.realisationTache.')) {
                $stripped = substr($key, strlen('filter.realisationTache.'));
                $canonical = $canonicalAliases[$stripped] ?? $stripped;
                $filters[$canonical] = $value;
                continue;
            }

            if (str_starts_with($key, 'filter_realisationTache_')) {
                $stripped = substr($key, strlen('filter_realisationTache_'));
                $canonical = $canonicalAliases[$stripped] ?? $this->reconstructDottedKey($stripped);
                $filters[$canonical] = $value;
                continue;
            }

            if (isset($canonicalAliases[$key])) {
                $filters[$canonicalAliases[$key]] = $value;
            }
        }

        return $filters;
    }

    private function reconstructDottedKey(string $underscored): string
    {
        $segments = explode('_', $underscored);
        if (count($segments) <= 1) {
            return $underscored;
        }

        $out = [$segments[0]];
        foreach (array_slice($segments, 1) as $segment) {
            if ($segment !== '' && ctype_upper($segment[0])) {
                $out[] = $segment;
            } else {
                $lastIdx = count($out) - 1;
                $out[$lastIdx] .= '_' . $segment;
            }
        }

        return implode('.', $out);
    }

    /**
     * Demande volontaire d'aide / passage en BESOIN_AIDE depuis le tableau de bord.
     *
     * @DynamicPermissionIgnore
     */
    public function demanderAideRemediation(int $id): JsonResponse
    {
        try {
            $rt = $this->realisationTacheService->demanderAideRemediation($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __("La tâche est passée en Besoin d'aide (demande d’accompagnement enregistrée)."),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => optional($rt->etatRealisationTache?->workflowTache)->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Permet à l'apprenant de reprendre en cours (IN_PROGRESS) depuis BESOIN_AIDE tout en gardant le suivi ouvert.
     *
     * @DynamicPermissionIgnore
     */
    public function reprendreDepuisBesoinAide(int $id): JsonResponse
    {
        try {
            $rt = $this->realisationTacheService->reprendreDepuisBesoinAide($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('La tâche a été reprise en cours.'),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => optional($rt->etatRealisationTache?->workflowTache)->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return $this->jsonValidationError($e);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Bascule rapide Apprenant/Formateur depuis les widgets (W-06 et Live Coding Tutoriel).
     *
     * @DynamicPermissionIgnore
     */
    public function changerEtatDepuisWidget(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'etat_code' => [
                'required',
                'string',
                'in:' . implode(',', \Modules\PkgRealisationTache\Services\RealisationTacheService::ETATS_APPRENANT_WIDGET_AUTORISES),
            ],
        ]);

        try {
            $rt = $this->realisationTacheService->changerEtatDepuisWidget($id, $validated['etat_code'], Auth::user());
            $workflowCode = optional($rt->etatRealisationTache?->workflowTache)->code;
            $label = match ($workflowCode) {
                WorkflowTacheEnum::IN_PROGRESS->value => __('En cours'),
                WorkflowTacheEnum::PAUSED->value => __('En pause'),
                WorkflowTacheEnum::TODO->value => __('À faire'),
                WorkflowTacheEnum::IN_LIVE_CODING->value => __('En Live Coding'),
                WorkflowTacheEnum::A_VALIDER_LIVE_CODING->value => __('En validation Live coding'),
                default => (string) $workflowCode,
            };

            return response()->json([
                'success' => true,
                'message' => __('La tâche est passée à : :etat.', ['etat' => $label]),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => $workflowCode,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (ValidationException $e) {
            return $this->jsonValidationError($e);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    private function jsonValidationError(ValidationException $e): JsonResponse
    {
        $raw = (string) (collect($e->errors())->flatten()->first() ?: $e->getMessage());
        $text = html_entity_decode(str_replace(['</li>', '</p>', '<br>', '<br/>', '</br>'], [' · ', ' ', ' ', ' ', ' '], $raw), ENT_QUOTES, 'UTF-8');
        $clean = trim(preg_replace('/\s+/', ' ', strip_tags($text)) ?? $text);
        $clean = rtrim($clean, ' ·');

        return response()->json([
            'success' => false,
            'message' => $clean !== '' ? $clean : __('Action impossible selon les règles métier.'),
            'errors' => $e->errors(),
        ], 422);
    }

    /**
     * Clôture explicite du suivi d'accompagnement par le Formateur (`est_traite = true`).
     *
     * @DynamicPermissionIgnore
     */
    public function marquerAccompagne(int $id): JsonResponse
    {
        try {
            $result = $this->realisationTacheService->marquerAccompagnementTraite($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('Accompagnement marqué comme traité.'),
                'realisation_tache_id' => $result['realisation_tache']->id,
                'workflow_code' => optional($result['realisation_tache']->etatRealisationTache?->workflowTache)->code,
                'est_traite' => $result['est_traite'],
                'traite_le' => $result['traite_le'],
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Réouvre un suivi d'accompagnement marqué comme traité (`est_traite = false`).
     *
     * @DynamicPermissionIgnore
     */
    public function reouvrirAccompagne(int $id): JsonResponse
    {
        try {
            $result = $this->realisationTacheService->reouvrirAccompagnement($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('Accompagnement réouvert dans la liste à accompagner.'),
                'realisation_tache_id' => $result['realisation_tache']->id,
                'workflow_code' => optional($result['realisation_tache']->etatRealisationTache?->workflowTache)->code,
                'est_traite' => $result['est_traite'],
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Passe une tâche à En cours (`IN_PROGRESS`) depuis le widget Formateur W-06.
     *
     * @DynamicPermissionIgnore
     */
    public function mettreEnCoursDepuisWidget(int $id): JsonResponse
    {
        try {
            $rt = $this->realisationTacheService->mettreEnCoursDepuisWidget($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('La tâche a été mise en cours.'),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => optional($rt->etatRealisationTache?->workflowTache)->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Reprise directe d'une tâche marquée ABSENT vers IN_PROGRESS.
     *
     * @DynamicPermissionIgnore
     */
    public function reprendreDepuisAbsent(int $id): JsonResponse
    {
        try {
            $rt = $this->realisationTacheService->reprendreDepuisAbsent($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('La tâche a été reprise en cours.'),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => optional($rt->etatRealisationTache?->workflowTache)->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Passage d'une tâche TO_APPROVE en cours d'évaluation (EN_EVALUATION).
     *
     * @DynamicPermissionIgnore
     */
    public function passerEnEvaluation(int $id): JsonResponse
    {
        try {
            $rt = $this->realisationTacheService->passerEnEvaluation($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('La tâche est maintenant en cours d’évaluation.'),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => optional($rt->etatRealisationTache?->workflowTache)->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Valide le Live Coding collectif et propage VALIDE_INTERMEDIAIRE aux pairs soumis.
     *
     * @DynamicPermissionIgnore
     */
    public function validerLiveCodingTutoriel(int $id): JsonResponse
    {
        try {
            $result = $this->realisationTacheService->validerLiveCodingTutoriel($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('Live Coding validé : :count paire(s) passé(s) en validation intermédiaire.', [
                    'count' => $result['valides_intermediaires_count'],
                ]),
                'realisation_tache_id' => $result['realisation_tache']->id,
                'valides_intermediaires_count' => $result['valides_intermediaires_count'],
                'date_fin_live_coding_collectif' => $result['date_fin_live_coding_collectif'],
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Met une tâche en pause (PAUSED) depuis le widget d'encadrement Formateur.
     *
     * @DynamicPermissionIgnore
     */
    public function mettreEnPauseDepuisWidget(int $id): JsonResponse
    {
        try {
            $rt = $this->realisationTacheService->mettreEnPauseDepuisWidget($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('La tâche a été mise en pause.'),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => optional($rt->etatRealisationTache?->workflowTache)->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Met une tâche en Non valide (NOT_VALIDATED) depuis le widget d'encadrement Formateur (Live Coding N1).
     *
     * @DynamicPermissionIgnore
     */
    public function mettreEnNonValideDepuisWidget(int $id): JsonResponse
    {
        try {
            $rt = $this->realisationTacheService->mettreEnNonValideDepuisWidget($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('La tâche a été marquée comme Non valide.'),
                'realisation_tache_id' => $rt->id,
                'workflow_code' => optional($rt->etatRealisationTache?->workflowTache)->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Autorise une tâche en cours à fonctionner en parallèle sans alerte « Grands problèmes ».
     *
     * @DynamicPermissionIgnore
     */
    public function autoriserParallele(int $id): JsonResponse
    {
        try {
            $rt = $this->realisationTacheService->autoriserTacheEnParallele($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __('Tâche autorisée en parallèle pour cet apprenant.'),
                'realisation_tache_id' => $rt->id,
                'is_parallel_allowed' => (bool) ($rt->is_parallel_allowed ?? false),
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Priorité 1 : Valide les pairs soumis/en évaluation après Live Coding (VALIDE_INTERMEDIAIRE).
     *
     * @DynamicPermissionIgnore
     */
    public function validerPairsPostLiveCoding(int $id): JsonResponse
    {
        try {
            $count = $this->realisationTacheService->validerPairsPostLiveCoding($id, Auth::user());

            return response()->json([
                'success' => true,
                'message' => __(':count pair(s) validé(s) en validation intermédiaire.', ['count' => $count]),
                'updated_count' => $count,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Priorité 2 : Passe les pairs en attente à VALIDE_INTERMEDIAIRE sur même Tache et même Groupe.
     *
     * @DynamicPermissionIgnore
     */
    public function passerPairsEnValideIntermediaire(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tache_id' => ['required', 'integer', 'min:1'],
            'groupe_id' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $count = $this->realisationTacheService->passerPairsEnValideIntermediaire(
                (int) $validated['tache_id'],
                (int) $validated['groupe_id'],
                Auth::user()
            );

            return response()->json([
                'success' => true,
                'message' => __(':count pair(s) passé(s) en validation intermédiaire.', ['count' => $count]),
                'updated_count' => $count,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function validerDepuisWidget(Request $request, int $id): JsonResponse
    {
        $validatedValuesRule = 'in:' . implode(',', WorkflowTacheEnum::validatedValues());
        $validated = $request->validate([
            'target_code' => ['nullable', 'string', $validatedValuesRule],
            'avec_pairs' => ['nullable', 'boolean'],
            'pairs_target_code' => ['nullable', 'string', $validatedValuesRule],
        ]);

        try {
            $result = $this->realisationTacheService->validerTacheDepuisWidget(
                $id,
                Auth::user(),
                $validated['target_code'] ?? WorkflowTacheEnum::APPROVED->value,
                (bool) ($validated['avec_pairs'] ?? false),
                $validated['pairs_target_code'] ?? WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value
            );

            return response()->json([
                'success' => true,
                'message' => __('Validation enregistrée (:code).', ['code' => $result['workflow_code']]),
                'workflow_code' => $result['workflow_code'],
                'pairs_updated' => $result['pairs_updated'],
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Liste les messages du chat d'une réalisation de tâche et les utilisateurs en train d'écrire.
     *
     * @DynamicPermissionIgnore
     */
    public function messagesIndex(int $realisationTache): JsonResponse
    {
        $entity = RealisationTache::findOrFail($realisationTache);

        try {
            $chatService = app(CommentaireRealisationTacheService::class);
            $user = Auth::user();
            $messages = $chatService->getMessagesForRealisationTache($entity, $user);
            $typingUsers = $chatService->getActiveTypingUsers($entity, $user);
            $pinnedFeedback = $chatService->getPinnedFeedbackText($entity);

            return response()->json([
                'success' => true,
                'data' => $messages,
                'typing_users' => $typingUsers,
                'pinned_feedback' => $pinnedFeedback,
                'can_manage_chat_revision' => $chatService->canManageChatRevision($user),
                'chat_auto_revision' => $chatService->getChatAutoRevisionPreference($user),
                'can_propose_revision' => $chatService->canProposeRevisionForTask($entity, $user),
                'workflow_code' => $entity->etatRealisationTache?->workflowTache?->code,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Enregistre en BDD la préférence du formateur (passer en révision nécessaire depuis le chat).
     *
     * @DynamicPermissionIgnore
     */
    public function saveChatRevisionPreference(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        try {
            $enabled = app(CommentaireRealisationTacheService::class)
                ->setChatAutoRevisionPreference(Auth::user(), (bool) $validated['enabled']);

            return response()->json([
                'success' => true,
                'enabled' => $enabled,
                'message' => $enabled
                    ? __('Passage automatique en révision nécessaire activé pour vos messages.')
                    : __('Passage automatique en révision nécessaire désactivé.'),
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Passe explicitement la tâche en état `REVISION_NECESSAIRE` depuis une proposition du chat.
     *
     * @DynamicPermissionIgnore
     */
    public function messagesPasserEnRevision(int $realisationTache): JsonResponse
    {
        $entity = RealisationTache::findOrFail($realisationTache);

        try {
            $chatService = app(CommentaireRealisationTacheService::class);
            $user = Auth::user();
            $result = $chatService->applyRevisionFromChat($entity, $user);

            return response()->json([
                'success' => true,
                'changed' => $result['changed'],
                'etat_realisation_tache_id' => $result['etat_realisation_tache_id'],
                'workflow_code' => $result['workflow_code'],
                'can_propose_revision' => $chatService->canProposeRevisionForTask($result['realisation_tache'], $user),
                'item' => $this->realisationTacheService->serializeItem($result['realisation_tache']),
                'message' => $result['changed']
                    ? __('La tâche est passée en « Révision nécessaire ».')
                    : __('La tâche est déjà en révision ou terminée.'),
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Permet au formateur de fixer (ou retirer) un message du chat comme feedback principal.
     *
     * @DynamicPermissionIgnore
     */
    public function messagesPinFeedback(int $realisationTache, int $message): JsonResponse
    {
        $entity = RealisationTache::findOrFail($realisationTache);
        $commentaire = CommentaireRealisationTache::findOrFail($message);

        try {
            $result = app(CommentaireRealisationTacheService::class)
                ->pinMessageAsFeedback($entity, $commentaire, Auth::user());

            return response()->json([
                'success' => true,
                'data' => $result['messages'],
                'pinned_feedback' => $result['pinned_feedback'],
                'item' => $this->realisationTacheService->serializeItem($result['realisation_tache']),
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Met à jour le statut « en train d'écrire » de l'utilisateur courant sur le chat de la tâche.
     *
     * @DynamicPermissionIgnore
     */
    public function messagesTyping(Request $request, int $realisationTache): JsonResponse
    {
        $entity = RealisationTache::findOrFail($realisationTache);
        $validated = $request->validate([
            'typing' => ['required', 'boolean'],
        ]);

        try {
            app(CommentaireRealisationTacheService::class)
                ->markTypingStatus($entity, Auth::user(), (bool) $validated['typing']);

            return response()->json([
                'success' => true,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Liste les messages envoyés en masse communs aux tâches cochées (formateur du projet uniquement).
     *
     * @DynamicPermissionIgnore
     */
    public function messagesBulkIndex(Request $request): JsonResponse
    {
        $user = Auth::user();
        abort_unless($user && $user->can('edit-realisationTache'), 403);

        $validated = $request->validate([
            'realisationTache_ids' => ['required', 'array', 'min:1', 'max:500'],
            'realisationTache_ids.*' => ['integer', 'distinct', 'min:1'],
        ]);

        try {
            $messages = app(CommentaireRealisationTacheService::class)
                ->getBulkMessagesForRealisationTaches($validated['realisationTache_ids'], $user);

            return response()->json([
                'success' => true,
                'data' => $messages,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Envoie un même message à toutes les réalisations de tâches cochées (réservé au formateur du projet).
     *
     * @DynamicPermissionIgnore
     */
    public function messagesBulkStore(Request $request): JsonResponse
    {
        $user = Auth::user();
        abort_unless($user && $user->can('edit-realisationTache'), 403);

        $request->merge(['commentaire' => trim((string) $request->input('commentaire', ''))]);
        $validated = $request->validate([
            'realisationTache_ids' => ['required', 'array', 'min:1', 'max:500'],
            'realisationTache_ids.*' => ['integer', 'distinct', 'min:1'],
            'commentaire' => ['required', 'string', 'max:5000'],
            'set_revision_necessaire' => ['nullable', 'boolean'],
        ]);

        try {
            $result = app(CommentaireRealisationTacheService::class)
                ->createBulkMessagesForRealisationTaches(
                    $validated['realisationTache_ids'],
                    $user,
                    $validated['commentaire'],
                    (bool) ($validated['set_revision_necessaire'] ?? false)
                );

            $summaryMessage = $result['revision_applied_count'] > 0
                ? __('Message envoyé à :tasks tâche(s) (:learners apprenant(s)) · :revisions passée(s) en révision.', [
                    'tasks' => $result['sent_tasks_count'],
                    'learners' => $result['recipients_count'],
                    'revisions' => $result['revision_applied_count'],
                ])
                : __('Message envoyé à :tasks tâche(s) (:learners apprenant(s)).', [
                    'tasks' => $result['sent_tasks_count'],
                    'learners' => $result['recipients_count'],
                ]);

            return response()->json([
                'success' => true,
                'message' => $summaryMessage,
                'message_ids' => $result['message_ids'],
                'sent_tasks_count' => $result['sent_tasks_count'],
                'recipients_count' => $result['recipients_count'],
                'revision_applied_count' => $result['revision_applied_count'],
                'data' => $result['message_preview'],
            ], 201);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Modifie en masse un lot de messages envoyés par le formateur.
     *
     * @DynamicPermissionIgnore
     */
    public function messagesBulkUpdate(Request $request): JsonResponse
    {
        $user = Auth::user();
        abort_unless($user && $user->can('edit-realisationTache'), 403);

        $request->merge(['commentaire' => trim((string) $request->input('commentaire', ''))]);
        $validated = $request->validate([
            'message_ids' => ['required', 'array', 'min:1', 'max:500'],
            'message_ids.*' => ['integer', 'distinct', 'min:1'],
            'commentaire' => ['required', 'string', 'max:5000'],
        ]);

        try {
            $result = app(CommentaireRealisationTacheService::class)
                ->updateBulkMessagesForFormateur($validated['message_ids'], $user, $validated['commentaire']);

            return response()->json([
                'success' => true,
                'message' => __('Message modifié sur :count tâche(s).', ['count' => $result['updated_count']]),
                'updated_count' => $result['updated_count'],
                'commentaire' => $result['commentaire'],
                'is_edited' => $result['is_edited'],
                'time_label' => $result['time_label'],
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Supprime en masse un lot de messages envoyés par le formateur.
     *
     * @DynamicPermissionIgnore
     */
    public function messagesBulkDestroy(Request $request): JsonResponse
    {
        $user = Auth::user();
        abort_unless($user && $user->can('edit-realisationTache'), 403);

        $validated = $request->validate([
            'message_ids' => ['required', 'array', 'min:1', 'max:500'],
            'message_ids.*' => ['integer', 'distinct', 'min:1'],
        ]);

        try {
            $result = app(CommentaireRealisationTacheService::class)
                ->deleteBulkMessagesForFormateur($validated['message_ids'], $user);

            return response()->json([
                'success' => true,
                'message' => __('Message supprimé sur :count tâche(s).', ['count' => $result['deleted_count']]),
                'deleted_count' => $result['deleted_count'],
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Ajoute un message au chat d'une réalisation de tâche.
     *
     * @DynamicPermissionIgnore
     */
    public function messagesStore(Request $request, int $realisationTache): JsonResponse
    {
        $entity = RealisationTache::findOrFail($realisationTache);
        $request->merge(['commentaire' => trim((string) $request->input('commentaire', ''))]);
        $validated = $request->validate([
            'commentaire' => ['required', 'string', 'max:5000'],
            'set_revision_necessaire' => ['nullable', 'boolean'],
        ]);

        try {
            $user = Auth::user();
            $chatService = app(CommentaireRealisationTacheService::class);
            $message = $chatService->createMessageForRealisationTache($entity, $user, $validated['commentaire']);

            $wantsRevision = array_key_exists('set_revision_necessaire', $validated)
                ? (bool) $validated['set_revision_necessaire']
                : $chatService->getChatAutoRevisionPreference($user);

            $revisionApplied = false;
            $revisionItem = null;
            $etatId = $entity->etat_realisation_tache_id ? (int) $entity->etat_realisation_tache_id : null;
            $workflowCode = $entity->etatRealisationTache?->workflowTache?->code;

            if ($wantsRevision && $chatService->canManageChatRevision($user)) {
                $revResult = $chatService->applyRevisionFromChat($entity, $user);
                $revisionApplied = (bool) $revResult['changed'];
                if ($revisionApplied) {
                    $revisionItem = $this->realisationTacheService->serializeItem($revResult['realisation_tache']);
                    $etatId = $revResult['etat_realisation_tache_id'];
                    $workflowCode = $revResult['workflow_code'];
                }
            }

            $freshEntity = RealisationTache::with('etatRealisationTache.workflowTache')->find($entity->id) ?? $entity;

            return response()->json([
                'success' => true,
                'data' => $message,
                'revision_applied' => $revisionApplied,
                'etat_realisation_tache_id' => $etatId,
                'workflow_code' => $workflowCode,
                'can_propose_revision' => $chatService->canProposeRevisionForTask($freshEntity, $user),
                'item' => $revisionItem,
            ], 201);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Met à jour un message du chat (auteur uniquement).
     *
     * @DynamicPermissionIgnore
     */
    public function messagesUpdate(Request $request, int $realisationTache, int $message): JsonResponse
    {
        $entity = RealisationTache::findOrFail($realisationTache);
        $commentaire = CommentaireRealisationTache::findOrFail($message);

        $request->merge(['commentaire' => trim((string) $request->input('commentaire', ''))]);
        $validated = $request->validate([
            'commentaire' => ['required', 'string', 'max:5000'],
        ]);

        try {
            $updated = app(CommentaireRealisationTacheService::class)
                ->updateMessageForRealisationTache($entity, $commentaire, Auth::user(), $validated['commentaire']);

            return response()->json([
                'success' => true,
                'data' => $updated,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Supprime un message du chat (auteur uniquement).
     *
     * @DynamicPermissionIgnore
     */
    public function messagesDestroy(int $realisationTache, int $message): JsonResponse
    {
        $entity = RealisationTache::findOrFail($realisationTache);
        $commentaire = CommentaireRealisationTache::findOrFail($message);

        try {
            app(CommentaireRealisationTacheService::class)
                ->deleteMessageForRealisationTache($entity, $commentaire, Auth::user());

            return response()->json([
                'success' => true,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        }
    }

    /**
     * Enregistre une note globale depuis l'onglet d'évaluation UA et la répartit sur les UA liées.
     *
     * @DynamicPermissionIgnore
     */
    public function repartirNoteUa(Request $request, int $realisationTache): JsonResponse
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $entity = RealisationTache::with([
            'tache.phaseEvaluation',
            'realisationProjet.affectationProjet.projet',
            'realisationProjet.affectationProjet.evaluateurs',
        ])->findOrFail($realisationTache);

        $requestedType = $request->input('ua_type');
        $uaType = in_array($requestedType, ['prototype', 'projet'], true)
            ? $requestedType
            : ($entity->isPrototypeEvaluation() ? 'prototype' : ($entity->isProjetEvaluation() ? 'projet' : null));

        $requiredUaPerm = $uaType === 'projet' ? 'edit-realisationUaProjet' : 'edit-realisationUaPrototype';
        if (!$user->can('edit-realisationTache') || !$user->can($requiredUaPerm)) {
            return response()->json([
                'success' => false,
                'message' => __('Vous n’avez pas la permission de noter les unités d’apprentissage.'),
            ], 403);
        }

        $activeRoleService = app(ActiveRoleService::class);
        $isPrivileged = $activeRoleService->hasActiveUiRole($user, [Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root']);
        if (!$isPrivileged) {
            $affectation = $entity->realisationProjet?->affectationProjet;
            $projetFormateurId = $affectation?->projet?->formateur_id;
            $isProjectTrainer = $projetFormateurId !== null
                && $user->formateur !== null
                && (int) $projetFormateurId === (int) $user->formateur->id;
            $isEvaluateur = $user->evaluateur !== null
                && ($affectation?->evaluateurs?->pluck('id')->contains($user->evaluateur->id) ?? false);

            if (!$isProjectTrainer && !$isEvaluateur) {
                return response()->json([
                    'success' => false,
                    'message' => __('Seul le formateur ou un évaluateur assigné au projet peut répartir cette note.'),
                ], 403);
            }
        }

        $validated = $request->validate([
            'note' => ['nullable', 'numeric', 'min:0'],
            'ua_type' => ['nullable', 'string', 'in:prototype,projet'],
        ]);

        $note = array_key_exists('note', $validated) && $validated['note'] !== null
            ? (float) $validated['note']
            : null;

        $result = $this->realisationTacheService->repartirNoteGlobaleUa($entity, $note, $uaType);

        return response()->json([
            'success' => true,
            'message' => __('Note globale répartie sur les unités d’apprentissage.'),
            'data' => $result,
        ]);
    }
}
