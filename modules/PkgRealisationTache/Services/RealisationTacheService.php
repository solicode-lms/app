<?php

namespace Modules\PkgRealisationTache\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\SysColorThemeResolver;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\App\Enums\TypeChapitreEnum;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\Base\BaseRealisationTacheService;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheAbsenceTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheActionsTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheChapitreUaTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheCreationHookTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheCrudTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheFilterTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheGetterTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheJobTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheMassCrudTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheNoteTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheRemediationTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheStatsTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheWidgetAccompagnementTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheWidgetApprenantTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheWidgetDebutSeanceTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheWidgetFileAttenteTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheWidgetFormateurTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheWidgetPilotageTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheWidgetQueryTrait;
use Modules\PkgRealisationTache\Services\Traits\RealisationTache\RealisationTacheWidgetRevisionTrait;

/**
 * Service métier RealisationTache — architecture V3 stateless (`Base3Service` + Traits modulaires).
 *
 * @gapp-version V3
 */
class RealisationTacheService extends BaseRealisationTacheService
{
    use RealisationTacheCrudTrait,
        RealisationTacheCreationHookTrait,
        RealisationTacheAbsenceTrait,
        RealisationTacheRemediationTrait,
        RealisationTacheStatsTrait,
        RealisationTacheChapitreUaTrait,
        RealisationTacheJobTrait,
        RealisationTacheActionsTrait,
        RealisationTacheNoteTrait,
        RealisationTacheGetterTrait,
        RealisationTacheFilterTrait,
        RealisationTacheMassCrudTrait,
        RealisationTacheWidgetAccompagnementTrait,
        RealisationTacheWidgetApprenantTrait,
        RealisationTacheWidgetPilotageTrait,
        RealisationTacheWidgetDebutSeanceTrait,
        RealisationTacheWidgetQueryTrait,
        RealisationTacheWidgetRevisionTrait,
        RealisationTacheWidgetFileAttenteTrait,
        RealisationTacheWidgetFormateurTrait;

    protected int $paginationLimit = 25;

    protected int $maxPaginationLimit = 100;

    /**
     * Garde-fou mémoire (table > 15 000 lignes avec $with lourd) :
     * retourne une collection légère bornée pour les listes déroulantes <select> de indexViewData().
     */
    public function allForSelect(int $limit = 100): Collection
    {
        return $this->model->withScope(function () use ($limit) {
            return $this->model::query()
                ->setEagerLoads([])
                ->with([
                    'tache:id,titre',
                    'realisationProjet:id,apprenant_id',
                    'realisationProjet.apprenant:id,nom,prenom',
                ])
                ->latest('id')
                ->limit($limit)
                ->get(['id', 'tache_id', 'realisation_projet_id', 'etat_realisation_tache_id', 'reference']);
        });
    }

    public function all(array $columns = ['*']): Collection
    {
        return $this->allForSelect(100);
    }

    protected array $index_with_relations = [
        'tache.livrables.natureLivrable',
        'tache.phaseEvaluation',
        'tache.chapitre',
        'tache.equipeProjet.sysColor',
        'tache.mobilisationUa',
        'etatRealisationTache.sysColor',
        'etatRealisationTache.workflowTache',
        'historiqueRealisationTaches',
        'tacheAffectation',
        'realisationProjet.apprenant.equipeProjets.sysColor',
        'realisationProjet.affectationProjet.projet.formateur.user',
        'realisationProjet.affectationProjet.evaluateurs.user',
        'livrablesRealisations.livrable.taches',
        'livrablesRealisations.livrable.natureLivrable',
        'evaluationRealisationTaches',
    ];

    protected array $booleanFields = ['is_live_coding', 'is_rattrapage'];

    protected array $inlineEditableFields = [
        'etat_realisation_tache_id',
        'note',
        'remarque_evaluateur',
    ];

    protected array $inlineFieldTypes = [
        'etat_realisation_tache_id' => 'select',
        'note' => 'number',
        'remarque_evaluateur' => 'string',
    ];

    /** @var array<string, mixed> */
    protected array $activeFilters = [];

    protected ?LengthAwarePaginator $lastPaginator = null;

    /** @var array<string, mixed> */
    protected array $serializedBatchContext = [];

    /** @var array<string, mixed>|null */
    protected ?array $lastInactiviteData = null;

    /** @var array<string|int, array<int, array<string, mixed>>>|null */
    protected ?array $etatsByFormateurCache = null;

    /** @var array<string, array<int, array<string, mixed>>>|null */
    protected ?array $etatsByFormateurListCache = null;

    public function setUnlimitedPagination(bool $unlimited): void
    {
        $this->maxPaginationLimit = $unlimited ? 1000 : 100;
    }

    public function setActiveFilters(array $filters): void
    {
        $this->activeFilters = $this->normalizeFilterVariables($filters);
    }

    /**
     * @return array<string, mixed>
     */
    public function getActiveFilters(): array
    {
        return $this->activeFilters;
    }

    public function getLastPaginator(): ?LengthAwarePaginator
    {
        return $this->lastPaginator;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getLastInactiviteData(): ?array
    {
        return $this->lastInactiviteData;
    }

    /**
     * Pagination stateless mémorisant les filtres actifs et préchargeant le contexte batch sans N+1.
     */
    public function paginateStateless(
        array $params = [],
        int $perPage = 0,
        array $withCount = [],
        array $columns = ['*']
    ): LengthAwarePaginator {
        $filters = is_array($params['filters'] ?? null) ? $params['filters'] : [];
        $this->setActiveFilters($filters);
        $params['filters'] = $this->activeFilters;

        $paginator = parent::paginateStateless($params, $perPage, $withCount, $columns);
        $this->lastPaginator = $paginator;

        $collection = $paginator->getCollection();
        if ($collection instanceof Collection && $collection->isNotEmpty()) {
            $collection->loadMissing([
                'realisationUaProjets' => static fn ($q) => $q
                    ->setEagerLoads([])
                    ->withoutGlobalScope('dynamicAttributes')
                    ->select(['id', 'realisation_tache_id', 'note', 'bareme']),
                'realisationUaPrototypes' => static fn ($q) => $q
                    ->setEagerLoads([])
                    ->withoutGlobalScope('dynamicAttributes')
                    ->select(['id', 'realisation_tache_id', 'note', 'bareme']),
            ]);

            $needsChapitre = $collection->filter(static fn ($rt) => $rt->tache?->chapitre === null);
            if ($needsChapitre->isNotEmpty()) {
                $needsChapitre->loadMissing([
                    'realisationChapitres' => static fn ($q) => $q
                        ->setEagerLoads([])
                        ->withoutGlobalScope('dynamicAttributes')
                        ->select(['id', 'realisation_tache_id', 'chapitre_id'])
                        ->with(['chapitre' => static fn ($cq) => $cq->setEagerLoads([])->withoutGlobalScope('dynamicAttributes')]),
                ]);
            }
        }

        $this->prepareSerializedBatchContext($collection);

        return $paginator;
    }

    /**
     * Charge une RealisationTache pour `show()`/`edit()` avec eager-loading maîtrisé (zéro cascade `$with`).
     */
    public function edit(int $id)
    {
        return DB::transaction(function () use ($id) {
            $empty = null;
            $this->executeRules('before', 'edit', $empty, $id);

            $entity = $this->model->newQuery()
                ->setEagerLoads([])
                ->with(array_merge($this->index_with_relations, [
                    'realisationUaProjets' => static fn ($q) => $q
                        ->setEagerLoads([])
                        ->withoutGlobalScope('dynamicAttributes')
                        ->select(['id', 'realisation_tache_id', 'note', 'bareme']),
                    'realisationUaPrototypes' => static fn ($q) => $q
                        ->setEagerLoads([])
                        ->withoutGlobalScope('dynamicAttributes')
                        ->select(['id', 'realisation_tache_id', 'note', 'bareme']),
                ]))
                ->find($id);

            if (!$entity) {
                return null;
            }

            if ($entity->tache?->chapitre === null) {
                $entity->load([
                    'realisationChapitres' => static fn ($q) => $q
                        ->setEagerLoads([])
                        ->withoutGlobalScope('dynamicAttributes')
                        ->select(['id', 'realisation_tache_id', 'chapitre_id'])
                        ->with(['chapitre' => static fn ($cq) => $cq->setEagerLoads([])->withoutGlobalScope('dynamicAttributes')]),
                ]);
            }

            $this->executeRules('after', 'edit', $entity, $id);
            $this->executeJob('after', 'create', $entity->id);
            $this->markNotificationsAsRead($id);

            return $entity;
        });
    }

    /**
     * Retourne le résumé HasMany pour la modale Détail sans déclencher les `$with` en cascade des modèles liés.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(RealisationTache $realisationTache, int $limit = 10): array
    {
        $evaluationRealisationTachesCount = $realisationTache->evaluationRealisationTaches()->toBase()->count();
        $evaluationRealisationTachesPreview = $evaluationRealisationTachesCount > 0
            ? $realisationTache->evaluationRealisationTaches()
                ->toBase()
                ->latest('id')
                ->take($limit)
                ->get(['id', 'note', 'message', 'reference'])
                ->map(static fn ($row) => [
                    'id' => $row->id,
                    'note' => $row->note,
                    'message' => $row->message,
                    'reference' => $row->reference,
                ])
                ->values()
                ->all()
            : [];

        $historiqueRealisationTachesCount = $realisationTache->historiqueRealisationTaches()->toBase()->count();
        $historiqueRealisationTachesPreview = $historiqueRealisationTachesCount > 0
            ? $realisationTache->historiqueRealisationTaches()
                ->toBase()
                ->latest('id')
                ->take($limit)
                ->get(['id', 'changement', 'dateModification', 'reference', 'isFeedback'])
                ->map(static fn ($row) => [
                    'id' => $row->id,
                    'changement' => $row->changement,
                    'reference' => $row->reference,
                    'isFeedback' => (bool) $row->isFeedback,
                    'dateModification' => $row->dateModification
                        ? Carbon::parse($row->dateModification)->format('Y-m-d H:i')
                        : null,
                ])
                ->values()
                ->all()
            : [];

        $realisationChapitresCount = $realisationTache->realisationChapitres()->toBase()->count();
        $realisationChapitresPreview = $realisationChapitresCount > 0
            ? $realisationTache->realisationChapitres()
                ->toBase()
                ->latest('id')
                ->take($limit)
                ->get(['id', 'date_debut', 'date_fin', 'dernier_update', 'commentaire_formateur', 'reference'])
                ->map(static fn ($row) => [
                    'id' => $row->id,
                    'commentaire_formateur' => $row->commentaire_formateur,
                    'reference' => $row->reference,
                    'date_debut' => $row->date_debut
                        ? Carbon::parse($row->date_debut)->format('Y-m-d H:i')
                        : null,
                    'date_fin' => $row->date_fin
                        ? Carbon::parse($row->date_fin)->format('Y-m-d H:i')
                        : null,
                    'dernier_update' => $row->dernier_update
                        ? Carbon::parse($row->dernier_update)->format('Y-m-d H:i')
                        : null,
                ])
                ->values()
                ->all()
            : [];

        $realisationUaProjetsCount = $realisationTache->realisationUaProjets()->toBase()->count();
        $realisationUaProjetsPreview = $realisationUaProjetsCount > 0
            ? $realisationTache->realisationUaProjets()
                ->toBase()
                ->latest('id')
                ->take($limit)
                ->get(['id', 'note', 'bareme', 'remarque_formateur', 'date_debut', 'date_fin', 'reference'])
                ->map(static fn ($row) => [
                    'id' => $row->id,
                    'note' => $row->note,
                    'bareme' => $row->bareme,
                    'remarque_formateur' => $row->remarque_formateur,
                    'reference' => $row->reference,
                    'date_debut' => $row->date_debut
                        ? Carbon::parse($row->date_debut)->format('Y-m-d H:i')
                        : null,
                    'date_fin' => $row->date_fin
                        ? Carbon::parse($row->date_fin)->format('Y-m-d H:i')
                        : null,
                ])
                ->values()
                ->all()
            : [];

        $realisationUaPrototypesCount = $realisationTache->realisationUaPrototypes()->toBase()->count();
        $realisationUaPrototypesPreview = $realisationUaPrototypesCount > 0
            ? $realisationTache->realisationUaPrototypes()
                ->setEagerLoads([])
                ->withoutGlobalScope('dynamicAttributes')
                ->with(['reponseQcms' => static fn ($q) => $q->select('reponse_qcms.id')])
                ->latest('id')
                ->take($limit)
                ->get(['id', 'realisation_tache_id', 'realisation_ua_id', 'bareme', 'note', 'remarque_formateur', 'date_debut', 'date_fin', 'reference', 'note_qcm', 'barem_qcm'])
                ->map(static fn ($row) => [
                    'id' => $row->id,
                    'bareme' => $row->bareme,
                    'note' => $row->note,
                    'remarque_formateur' => $row->remarque_formateur,
                    'reference' => $row->reference,
                    'note_qcm' => $row->note_qcm,
                    'barem_qcm' => $row->barem_qcm,
                    'date_debut' => $row->date_debut
                        ? Carbon::parse($row->date_debut)->format('Y-m-d H:i')
                        : null,
                    'date_fin' => $row->date_fin
                        ? Carbon::parse($row->date_fin)->format('Y-m-d H:i')
                        : null,
                    'reponseQcms' => $row->reponseQcms->pluck('id')->values()->all(),
                ])
                ->values()
                ->all()
            : [];

        $liveCodingsCount = $realisationTache->liveCodings()->toBase()->count();
        $liveCodingsPreview = $liveCodingsCount > 0
            ? $realisationTache->liveCodings()
                ->toBase()
                ->reorder('id', 'desc')
                ->take($limit)
                ->get(['id', 'reference', 'tentative', 'est_valide', 'date_passage', 'commentaire'])
                ->map(static fn ($row) => [
                    'id' => $row->id,
                    'reference' => $row->reference,
                    'tentative' => $row->tentative,
                    'commentaire' => $row->commentaire,
                    'est_valide' => (bool) $row->est_valide,
                    'date_passage' => $row->date_passage
                        ? Carbon::parse($row->date_passage)->format('Y-m-d H:i')
                        : null,
                ])
                ->values()
                ->all()
            : [];

        $presenceTacheAbsencesCount = $realisationTache->presenceTacheAbsences()->toBase()->count();
        $presenceTacheAbsencesPreview = $presenceTacheAbsencesCount > 0
            ? $realisationTache->presenceTacheAbsences()
                ->toBase()
                ->latest('id')
                ->take($limit)
                ->get(['id', 'reference'])
                ->map(static fn ($row) => [
                    'id' => $row->id,
                    'reference' => $row->reference,
                ])
                ->values()
                ->all()
            : [];

        $revisionTachesCount = $realisationTache->revisionTaches()->toBase()->count();
        $revisionTachesPreview = $revisionTachesCount > 0
            ? $realisationTache->revisionTaches()
                ->toBase()
                ->latest('id')
                ->take($limit)
                ->get(['id', 'reference', 'tentative', 'date_demande', 'message_formateur', 'date_soumission', 'date_validation', 'est_valide'])
                ->map(static fn ($row) => [
                    'id' => $row->id,
                    'reference' => $row->reference,
                    'tentative' => $row->tentative,
                    'message_formateur' => $row->message_formateur,
                    'est_valide' => (bool) $row->est_valide,
                    'date_demande' => $row->date_demande
                        ? Carbon::parse($row->date_demande)->format('Y-m-d H:i')
                        : null,
                    'date_soumission' => $row->date_soumission
                        ? Carbon::parse($row->date_soumission)->format('Y-m-d H:i')
                        : null,
                    'date_validation' => $row->date_validation
                        ? Carbon::parse($row->date_validation)->format('Y-m-d H:i')
                        : null,
                ])
                ->values()
                ->all()
            : [];

        $suiviAccompagnementsCount = $realisationTache->suiviAccompagnements()->toBase()->count();
        $suiviAccompagnementsPreview = $suiviAccompagnementsCount > 0
            ? $realisationTache->suiviAccompagnements()
                ->toBase()
                ->latest('id')
                ->take($limit)
                ->get(['id', 'type_remediation', 'est_traite', 'diagnostic', 'traite_le', 'constat_accompagnement', 'est_resolu', 'reference'])
                ->map(static fn ($row) => [
                    'id' => $row->id,
                    'type_remediation' => $row->type_remediation,
                    'diagnostic' => $row->diagnostic,
                    'constat_accompagnement' => $row->constat_accompagnement,
                    'reference' => $row->reference,
                    'est_traite' => (bool) $row->est_traite,
                    'est_resolu' => (bool) $row->est_resolu,
                    'traite_le' => $row->traite_le
                        ? Carbon::parse($row->traite_le)->format('Y-m-d H:i')
                        : null,
                ])
                ->values()
                ->all()
            : [];

        return [
            'evaluationRealisationTaches_count' => $evaluationRealisationTachesCount,
            'evaluationRealisationTaches_preview' => $evaluationRealisationTachesPreview,
            'historiqueRealisationTaches_count' => $historiqueRealisationTachesCount,
            'historiqueRealisationTaches_preview' => $historiqueRealisationTachesPreview,
            'realisationChapitres_count' => $realisationChapitresCount,
            'realisationChapitres_preview' => $realisationChapitresPreview,
            'realisationUaProjets_count' => $realisationUaProjetsCount,
            'realisationUaProjets_preview' => $realisationUaProjetsPreview,
            'realisationUaPrototypes_count' => $realisationUaPrototypesCount,
            'realisationUaPrototypes_preview' => $realisationUaPrototypesPreview,
            'liveCodings_count' => $liveCodingsCount,
            'liveCodings_preview' => $liveCodingsPreview,
            'presenceTacheAbsences_count' => $presenceTacheAbsencesCount,
            'presenceTacheAbsences_preview' => $presenceTacheAbsencesPreview,
            'revisionTaches_count' => $revisionTachesCount,
            'revisionTaches_preview' => $revisionTachesPreview,
            'suiviAccompagnements_count' => $suiviAccompagnementsCount,
            'suiviAccompagnements_preview' => $suiviAccompagnementsPreview,
        ];
    }

    /**
     * Scopage multi-rôles stateless :
     * - Admin / Root : accès complet
     * - Formateur / Admin-Formateur : tâches des projets encadrés ou évalués
     * - Évaluateur : tâches des projets ou évaluations assignés
     * - Apprenant : ses propres réalisations de tâches
     */
    protected function applyOwnershipScope(Builder $query): Builder
    {
        if (!$this->shouldScopeByOwnership()) {
            return $query;
        }

        $user = Auth::user();
        if (!$user || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole([User::RESPONSABLE_FORMATION, 'root']))) {
            return $query;
        }

        $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);
        $isEvaluateur = $user->hasRole(Role::EVALUATEUR_ROLE);
        $isApprenant = $user->hasRole(Role::APPRENANT_ROLE);

        if (!$isFormateur && !$isEvaluateur && !$isApprenant) {
            return parent::applyOwnershipScope($query);
        }

        return $query->where(function (Builder $scoped) use ($user, $isFormateur, $isEvaluateur, $isApprenant) {
            $first = true;
            $addScope = static function (string $relation, \Closure $callback) use ($scoped, &$first): void {
                $method = $first ? 'whereHas' : 'orWhereHas';
                $first = false;
                $scoped->{$method}($relation, $callback);
            };

            if ($isFormateur) {
                $addScope('realisationProjet.affectationProjet.projet.formateur', static function (Builder $q) use ($user) {
                    $q->where('user_id', $user->id);
                });
            }

            if ($isEvaluateur || $isFormateur) {
                $addScope('realisationProjet.affectationProjet.evaluateurs', static function (Builder $q) use ($user) {
                    $q->where('user_id', $user->id);
                });
            }

            if ($isApprenant) {
                $addScope('realisationProjet.apprenant', static function (Builder $q) use ($user) {
                    $q->where('user_id', $user->id);
                });
            }
        });
    }

    /**
     * Restreint `remarque_evaluateur` au rôle `evaluateur` uniquement.
     *
     * @return array<string, array<int, string>>
     */
    public function editableFieldsByRoles(): array
    {
        return array_merge(parent::editableFieldsByRoles(), [
            'remarque_evaluateur' => [Role::EVALUATEUR_ROLE],
            'is_rattrapage' => [
                Role::FORMATEUR_ROLE,
                Role::ADMIN_FORMATEUR_ROLE,
                Role::RESPONSABLE_FORMATION_ROLE,
                'root',
            ],
        ]);
    }

    /**
     * Résout les champs éditables en tenant compte de tous les rôles actifs de l'utilisateur.
     *
     * @return array<int, string>
     */
    public function getFieldsEditable(): array
    {
        $roleNames = Auth::user()?->roles()->pluck('name')->all() ?? [];
        if (empty($roleNames)) {
            return [];
        }

        $roleMap = $this->editableFieldsByRoles();

        $restricted = collect($roleMap)
            ->filter(static fn (array $roles) => count(array_intersect($roleNames, $roles)) > 0)
            ->keys();

        $defaults = collect($this->fieldsSearchable)
            ->reject(static fn (string $field) => array_key_exists($field, $roleMap));

        $manyToMany = collect($this->manyToManyFields)
            ->reject(static fn (string $field) => array_key_exists($field, $roleMap));

        return $restricted
            ->merge($defaults)
            ->merge($manyToMany)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Retourne les 3 types de vues supportés par l'écran index V3.
     *
     * @return array<int, array{type: string, label: string, icon: string}>
     */
    public function getViewTypes(): array
    {
        return [
            [
                'type' => 'table',
                'label' => __('Vue Tableau'),
                'icon' => 'fas fa-table',
            ],
            [
                'type' => 'kanban',
                'label' => __('Vue Kanban'),
                'icon' => 'fas fa-columns',
            ],
            [
                'type' => 'table-evaluation',
                'label' => __('Vue Évaluation'),
                'icon' => 'fas fa-clipboard-check',
            ],
        ];
    }

    /**
     * Scope les options inline d'état au formateur du projet (et whitelist apprenant si non-formateur).
     *
     * @return array<int, array{value: string, label: string, color?: string}>
     */
    protected function resolveInlineSelectOptions(Model $entity, string $field): array
    {
        if ($field !== 'etat_realisation_tache_id') {
            return parent::resolveInlineSelectOptions($entity, $field);
        }

        if ($entity instanceof RealisationTache) {
            $entity->loadMissing('etatRealisationTache.workflowTache', 'realisationProjet.affectationProjet.projet');
        }

        $formateurId = $entity->realisationProjet?->affectationProjet?->projet?->formateur_id
            ?? $entity->etatRealisationTache?->formateur_id;

        $query = EtatRealisationTache::with(['sysColor', 'workflowTache'])->orderBy('ordre');
        if ($formateurId) {
            $query->where('formateur_id', $formateurId);
        }

        $user = Auth::user();
        $isPrivileged = !$user || $user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root', Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);
        if (!$isPrivileged && $user->hasRole(Role::APPRENANT_ROLE)) {
            $currentEnum = $entity->etatRealisationTache?->resolveWorkflowEnum();
            $restricted = WorkflowTacheEnum::apprenantAllowedTransitionsFrom($currentEnum);
            if ($restricted !== null) {
                $allowedCodes = $restricted;
            } else {
                $allowedCodes = WorkflowTacheEnum::apprenantSelectableValues();
                if ($currentCode = $entity->etatRealisationTache?->resolveWorkflowCode()) {
                    $allowedCodes[] = $currentCode;
                }
            }
            $allowedCodes = array_values(array_unique($allowedCodes));
            $hasWorkflowCode = EtatRealisationTache::hasWorkflowCodeColumn();
            $query->where(static function (Builder $outer) use ($allowedCodes, $hasWorkflowCode): void {
                if ($hasWorkflowCode) {
                    $outer->whereIn('workflow_code', $allowedCodes)
                        ->orWhere(static function (Builder $fallback) use ($allowedCodes): void {
                            $fallback->whereNull('workflow_code')
                                ->whereHas('workflowTache', static fn (Builder $q) => $q->whereIn('code', $allowedCodes));
                        });
                } else {
                    $outer->whereHas('workflowTache', static fn (Builder $q) => $q->whereIn('code', $allowedCodes));
                }
            });
        }

        return $query->get()->map(static function (EtatRealisationTache $item): array {
            $option = [
                'value' => (string) $item->getKey(),
                'label' => (string) $item->nom,
            ];
            if ($item->sysColor?->hex) {
                $option['color'] = (string) $item->sysColor->hex;
            }

            return $option;
        })->values()->all();
    }

    /**
     * Précharge les révisions, tâches précédentes et états formateur pour la page courante (zéro N+1).
     */
    protected function prepareSerializedBatchContext(Collection $items): void
    {
        $projetIds = $items->pluck('realisation_projet_id')->filter()->unique()->values();

        $previousTasksGrouped = $projetIds->isNotEmpty()
            ? RealisationTache::query()
                ->setEagerLoads([])
                ->withoutGlobalScope('dynamicAttributes')
                ->whereIn('realisation_projet_id', $projetIds)
                ->with([
                    'tache' => static fn ($q) => $q->setEagerLoads([])->withoutGlobalScope('dynamicAttributes')->select(['id', 'titre', 'ordre', 'priorite']),
                    'etatRealisationTache' => static fn ($q) => $q->setEagerLoads([])->select(['id', 'nom', 'workflow_tache_id'])->with('workflowTache:id,code'),
                ])
                ->get(['id', 'tache_id', 'etat_realisation_tache_id', 'realisation_projet_id'])
                ->groupBy('realisation_projet_id')
            : collect();

        $revisionsGrouped = $previousTasksGrouped->map(
            static fn (Collection $group) => $group
                ->filter(static fn (RealisationTache $rt) => $rt->etatRealisationTache?->workflowTache?->code === WorkflowTacheEnum::REVISION_NECESSAIRE->value)
                ->values()
        )->filter(static fn (Collection $group) => $group->isNotEmpty());

        $this->serializedBatchContext = [
            'revisions_grouped' => $revisionsGrouped,
            'previous_tasks_grouped' => $previousTasksGrouped,
            'etats_by_formateur' => $this->loadEtatsByFormateurAndWorkflow(),
        ];
    }

    /**
     * Retourne la map des états indexés par formateur_id et workflow_tache_id (pour Kanban & sélecteurs).
     *
     * @return array<string|int, array<int, array<string, mixed>>>
     */
    public function loadEtatsByFormateurAndWorkflow(): array
    {
        if ($this->etatsByFormateurCache !== null) {
            return $this->etatsByFormateurCache;
        }

        $etats = EtatRealisationTache::with(['sysColor', 'workflowTache'])
            ->orderBy('ordre')
            ->get();

        $map = ['__default__' => []];
        foreach ($etats as $etat) {
            if (!$etat->workflow_tache_id) {
                continue;
            }
            $entry = [
                'id' => (int) $etat->id,
                'nom' => (string) $etat->nom,
                'workflow_tache_id' => (int) $etat->workflow_tache_id,
                'workflow_code' => $etat->workflowTache?->code,
                'color' => $etat->sysColor?->hex ?? '#6c757d',
                'is_editable_only_by_formateur' => (bool) $etat->is_editable_only_by_formateur,
            ];

            $fKey = $etat->formateur_id ? (string) $etat->formateur_id : '__default__';
            $map[$fKey][(int) $etat->workflow_tache_id] ??= $entry;
            $map['__default__'][(int) $etat->workflow_tache_id] ??= $entry;
        }

        return $this->etatsByFormateurCache = $map;
    }

    /**
     * Retourne la liste des états groupée par `formateur_id` (`id`, `nom`, `color`).
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function loadEtatsByFormateur(): array
    {
        if ($this->etatsByFormateurListCache !== null) {
            return $this->etatsByFormateurListCache;
        }

        $etats = EtatRealisationTache::with(['sysColor', 'workflowTache'])
            ->orderBy('ordre')
            ->get();

        $grouped = ['__default__' => []];
        foreach ($etats as $etat) {
            $entry = [
                'id' => (int) $etat->id,
                'nom' => (string) $etat->nom,
                'color' => (string) ($etat->sysColor?->hex ?? '#6c757d'),
                'workflow_tache_id' => $etat->workflow_tache_id ? (int) $etat->workflow_tache_id : null,
                'workflow_code' => $etat->workflowTache?->code,
                'is_editable_only_by_formateur' => (bool) $etat->is_editable_only_by_formateur,
            ];

            $fKey = $etat->formateur_id ? (string) $etat->formateur_id : '__default__';
            $grouped[$fKey][] = $entry;
        }

        return $this->etatsByFormateurListCache = $grouped;
    }

    /**
     * Sérialise une RealisationTache avec toutes les métadonnées nécessaires aux vues Tableau, Kanban et Évaluation (sans XSS).
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        if ($item instanceof RealisationTache) {
            $item->loadMissing([
                'tache.livrables.natureLivrable',
                'tache.phaseEvaluation',
                'tache.chapitre',
                'tache.equipeProjet.sysColor',
                'tache.mobilisationUa',
                'etatRealisationTache.sysColor',
                'etatRealisationTache.workflowTache',
                'historiqueRealisationTaches',
                'tacheAffectation',
                'realisationProjet.apprenant.equipeProjets.sysColor',
                'realisationProjet.affectationProjet.projet',
                'realisationProjet.affectationProjet.evaluateurs',
                'livrablesRealisations.livrable.taches',
                'livrablesRealisations.livrable.natureLivrable',
                'evaluationRealisationTaches',
            ]);

            if (!$item->relationLoaded('realisationUaProjets')) {
                $item->load([
                    'realisationUaProjets' => static fn ($q) => $q
                        ->setEagerLoads([])
                        ->withoutGlobalScope('dynamicAttributes')
                        ->select(['id', 'realisation_tache_id', 'note', 'bareme']),
                ]);
            }

            if (!$item->relationLoaded('realisationUaPrototypes')) {
                $item->load([
                    'realisationUaPrototypes' => static fn ($q) => $q
                        ->setEagerLoads([])
                        ->withoutGlobalScope('dynamicAttributes')
                        ->select(['id', 'realisation_tache_id', 'note', 'bareme']),
                ]);
            }

            if ($item->tache?->chapitre === null && !$item->relationLoaded('realisationChapitres')) {
                $item->load([
                    'realisationChapitres' => static fn ($q) => $q
                        ->setEagerLoads([])
                        ->withoutGlobalScope('dynamicAttributes')
                        ->select(['id', 'realisation_tache_id', 'chapitre_id'])
                        ->with(['chapitre' => static fn ($cq) => $cq->setEagerLoads([])->withoutGlobalScope('dynamicAttributes')]),
                ]);
            }
        }

        $data = parent::serializeItem($item);

        $tache = $item->tache;
        $rp = $item->realisationProjet;
        $affectation = $rp?->affectationProjet;
        $projet = $affectation?->projet ?? $tache?->projet;
        $apprenant = $rp?->apprenant;
        $etat = $item->etatRealisationTache;
        $workflow = $etat?->workflowTache;
        $chapitre = $tache?->chapitre ?? $item->realisationChapitres?->first()?->chapitre;

        $typeChapitreEnum = $chapitre
            ? (TypeChapitreEnum::tryFrom((string) ($chapitre->type_chapitre ?? TypeChapitreEnum::DEFAULT))
                ?? TypeChapitreEnum::TUTO_ISOLE)
            : null;

        $tacheTitle = (string) ($tache?->titre ?? '');
        $tacheDisplayTitle = $this->formatCleanTacheTitle($tacheTitle !== '' ? $tacheTitle : (string) ($tache ?? ''), $typeChapitreEnum);
        $tacheNumber = $tache?->priorite ?? $tache?->ordre;

        $user = Auth::user();
        $isFormateurOrAdmin = !$user || $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, Role::ADMIN_FORMATEUR_ROLE, 'root']);

        $livrablesAttendus = collect($tache?->livrables ?? []);
        $realises = ($item->livrablesRealisations ?? collect())
            ->filter(static fn ($lr) => $lr->livrable && $lr->livrable->taches->pluck('id')->contains($item->tache_id))
            ->values();
        $realisesIds = $realises->pluck('livrable_id')->all();
        $manquants = $livrablesAttendus->filter(static fn ($l) => !in_array($l->id, $realisesIds, true))->values();

        $livrablesVisibles = [];
        foreach ($realises as $lr) {
            $livrable = $lr->livrable;
            if ($livrable?->is_affichable_seulement_par_formateur && !$isFormateurOrAdmin) {
                continue;
            }
            $titre1 = (string) ($livrable?->titre ?? '');
            $titre2 = (string) ($lr->titre ?? '');
            $lien = (string) ($lr->lien ?? '');
            $livrablesVisibles[] = [
                'id' => (int) $lr->id,
                'livrable_id' => (int) $lr->livrable_id,
                'titre' => $titre1 !== '' ? $titre1 : $titre2,
                'sous_titre' => $this->normalizeLivrableLabel($titre1) !== $this->normalizeLivrableLabel($titre2) ? $titre2 : null,
                'lien' => $lien,
                'dev_url' => method_exists($lr, 'getGithubDevUrl') ? $lr->getGithubDevUrl() : $this->resolveGithubDevUrl($lien),
                'icon' => $this->resolveLivrableIcon($livrable?->natureLivrable?->nom ?? ''),
                'manquant' => false,
            ];
        }

        foreach ($manquants as $liv) {
            if ($liv->is_affichable_seulement_par_formateur && !$isFormateurOrAdmin) {
                continue;
            }
            $livrablesVisibles[] = [
                'id' => 'missing-' . $liv->id,
                'livrable_id' => (int) $liv->id,
                'titre' => (string) ($liv->titre ?? 'Livrable'),
                'sous_titre' => __('Livrable non soumis'),
                'lien' => null,
                'dev_url' => null,
                'icon' => $this->resolveLivrableIcon($liv->natureLivrable?->nom ?? ''),
                'manquant' => true,
            ];
        }

        $formateurId = $projet?->formateur_id ?? $etat?->formateur_id;
        $etatsMap = $this->serializedBatchContext['etats_by_formateur'] ?? $this->loadEtatsByFormateurAndWorkflow();
        $formateurEtats = $formateurId && isset($etatsMap[(string) $formateurId])
            ? $etatsMap[(string) $formateurId]
            : ($etatsMap['__default__'] ?? []);

        $etatOptionsByWorkflow = [];
        foreach ($formateurEtats as $wfId => $meta) {
            if (!empty($meta['workflow_code'])) {
                $etatOptionsByWorkflow[$meta['workflow_code']] = (int) $meta['id'];
            }
            $etatOptionsByWorkflow[(string) $wfId] = (int) $meta['id'];
        }

        $revisionsGrouped = $this->serializedBatchContext['revisions_grouped'] ?? collect();
        $previousTasksGrouped = $this->serializedBatchContext['previous_tasks_grouped'] ?? collect();
        $priority = $tache?->priorite ?? 0;
        $revisionsBefore = ($revisionsGrouped->get($item->realisation_projet_id) ?? collect())
            ->filter(static fn ($rev) => ($rev->tache?->priorite ?? 0) < $priority && (int) $rev->id !== (int) $item->id)
            ->map(static fn ($rev) => [
                'id' => (int) $rev->id,
                'titre' => (string) ($rev->tache?->titre ?? ''),
            ])
            ->values()
            ->all();

        $ordreCourant = $tache?->ordre;
        $rtPrecedente = $ordreCourant
            ? ($previousTasksGrouped->get($item->realisation_projet_id) ?? collect())
                ->first(static fn ($rt) => $rt->tache?->ordre === ($ordreCourant - 1))
            : null;

        $equipesApprenant = method_exists($item, 'getEquipesApprenant')
            ? $item->getEquipesApprenant()
            : collect();
        $equipeApprenantFirst = $equipesApprenant->first();
        $equipeSysColor = $tache?->equipeProjet?->sysColor ?? $equipeApprenantFirst?->sysColor;
        $equipeColor = $equipeSysColor?->hex;
        $equipeColorSlug = $equipeSysColor ? SysColorThemeResolver::resolveSlug($equipeSysColor) : null;

        $lastHist = $item->historiqueRealisationTaches?->last();
        $lastModifiedHuman = $lastHist?->dateModification
            ? Carbon::parse($lastHist->dateModification)->diffForHumans()
            : null;
        $workDurationStats = $item instanceof RealisationTache
            ? $this->computeWorkDurationStats($item, $etatsMap, $formateurId ? (int) $formateurId : null, $workflow?->code)
            : ['minutes' => 0, 'humain' => '0min', 'sessions' => 0, 'en_cours' => false];

        $inactiviteMeta = $this->lastInactiviteData['metadata'] ?? [];
        $inactiviteInfo = $inactiviteMeta[$item->id] ?? null;

        $baremeTotal = method_exists($item, 'getBaremeTotalNotes') ? $item->getBaremeTotalNotes() : ($tache?->note ?? 0);
        $displayNote = method_exists($item, 'getDisplayNote') ? $item->getDisplayNote() : $item->note;
        $averageNote = method_exists($item, 'getAverageNote') ? $item->getAverageNote() : $item->note;
        $displayMessageRaw = method_exists($item, 'getDisplayMessage') ? $item->getDisplayMessage() : $item->remarque_evaluateur;

        $affectationId = $rp?->affectation_projet_id;
        $apprenantId = $rp?->apprenant_id;
        $projetId = $projet?->id;

        $data['etag'] = $this->etag($item);
        $data['label'] = $tacheDisplayTitle !== '' ? $tacheDisplayTitle : ($tacheTitle !== '' ? $tacheTitle : (string) ($data['label'] ?? $item->getKey()));
        $data['tache_titre'] = $tacheTitle;
        $data['tache_display_title'] = $tacheDisplayTitle !== '' ? $tacheDisplayTitle : $tacheTitle;
        $data['tache_number'] = $tacheNumber !== null ? (int) $tacheNumber : null;
        $data['tache_description_excerpt'] = $tache?->description
            ? Str::limit(trim(html_entity_decode(strip_tags((string) $tache->description), ENT_QUOTES, 'UTF-8')), 150)
            : null;
        $data['tache_priorite'] = $tache?->priorite !== null ? (int) $tache->priorite : null;
        $data['tache_ordre'] = $tache?->ordre !== null ? (int) $tache->ordre : null;
        $data['tache_date_debut'] = $tache?->dateDebut ? Carbon::parse($tache->dateDebut)->format('d/m') : null;
        $data['tache_date_fin'] = $tache?->dateFin ? Carbon::parse($tache->dateFin)->format('d/m/Y H:i') : null;
        $data['tache_deadline_human'] = $tache?->dateFin ? Carbon::parse($tache->dateFin)->diffForHumans() : null;
        $data['tache_deadline_is_late'] = $tache?->dateFin ? Carbon::parse($tache->dateFin)->isPast() : false;
        $data['phase_evaluation_code'] = $tache?->phaseEvaluation?->code;
        $data['phase_evaluation_label'] = $tache?->phaseEvaluation ? (string) $tache->phaseEvaluation : null;
        $data['type_chapitre_label'] = $typeChapitreEnum?->label();
        $data['type_chapitre_badge_class'] = $typeChapitreEnum?->badgeClass();
        $data['chapitre_url'] = $chapitre?->lien ?: null;
        $data['mobilisation_ua_label'] = $tache?->mobilisationUa ? (string) $tache->mobilisationUa : null;
        $data['equipe_tache_nom'] = $tache?->equipeProjet?->nom;
        $data['equipe_tache_description'] = $tache?->equipeProjet?->description;

        $data['apprenant_id'] = $apprenantId ? (int) $apprenantId : null;
        $data['apprenant_nom'] = $apprenant ? trim(($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? '')) : '—';
        $data['affectation_projet_id'] = $affectationId ? (int) $affectationId : null;
        $data['projet_id'] = $projetId ? (int) $projetId : null;
        $data['projet_titre'] = $projet?->titre ?? '—';
        $data['formateur_id'] = $formateurId ? (int) $formateurId : null;

        $data['workflow_tache_id'] = $etat?->workflow_tache_id ? (int) $etat->workflow_tache_id : null;
        $data['workflow_code'] = $workflow?->code;
        $data['etat_nom'] = $etat?->nom ?? '—';
        $data['etat_color'] = $etat?->sysColor?->hex ?? '#6c757d';
        $data['etat_color_slug'] = SysColorThemeResolver::resolveSlug($etat?->sysColor);
        $data['last_modified_human'] = $lastModifiedHuman;
        $data['temps_passe_minutes'] = $workDurationStats['minutes'];
        $data['temps_passe_humain'] = $workDurationStats['humain'];
        $data['temps_passe_sessions'] = $workDurationStats['sessions'];
        $data['temps_passe_en_cours'] = $workDurationStats['en_cours'];

        $data['note'] = $item->note !== null ? (float) $item->note : null;
        $data['display_note'] = $displayNote !== null ? round((float) $displayNote, 2) : null;
        $data['average_note'] = $averageNote !== null ? round((float) $averageNote, 2) : null;
        $data['tache_bareme'] = $tache?->note !== null ? (float) $tache->note : null;
        $data['bareme_total_notes'] = (float) $baremeTotal;
        $data['display_message_text'] = $this->sanitizePlainText($displayMessageRaw);
        $data['remarques_formateur_text'] = $this->sanitizePlainText($item->remarques_formateur);
        $data['remarques_apprenant_text'] = $this->sanitizePlainText($item->remarques_apprenant);

        $data['is_live_coding'] = (bool) $item->is_live_coding;
        $data['is_rattrapage'] = (bool) ($item->is_rattrapage ?? false);
        $data['is_prototype_n2'] = $tache ? $tache->isPrototype() : false;
        $data['is_live_coding_task'] = (bool) ($tache?->is_live_coding_task ?? false);
        $data['is_live_coding_eligible'] = method_exists($item, 'isLiveCodingEligible') ? $item->isLiveCodingEligible() : false;
        $data['seuil_live_coding'] = method_exists($item, 'getSeuilLiveCoding') ? $item->getSeuilLiveCoding() : 50;
        $data['progression_collective'] = $item->tacheAffectation?->pourcentage_realisation_cache !== null
            ? (float) $item->tacheAffectation->pourcentage_realisation_cache
            : null;
        $data['apprenant_live_coding'] = is_array($item->tacheAffectation?->apprenant_live_coding_cache)
            ? ($item->tacheAffectation->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        $rtUaProjetsCount = $item->relationLoaded('realisationUaProjets')
            ? $item->realisationUaProjets->count()
            : (int) ($item->realisation_ua_projets_count ?? 0);
        $rtUaPrototypesCount = $item->relationLoaded('realisationUaPrototypes')
            ? $item->realisationUaPrototypes->count()
            : (int) ($item->realisation_ua_prototypes_count ?? 0);
        $isProjetEvaluation = ($item instanceof RealisationTache && $item->isProjetEvaluation())
            || $rtUaProjetsCount > 0;
        $isPrototypeEvaluation = ($item instanceof RealisationTache && $item->isPrototypeEvaluation())
            || ($rtUaPrototypesCount > 0 && !$isProjetEvaluation);

        $data['nombre_livrables'] = $realises->count();
        $data['livrables_attendus_count'] = $livrablesAttendus->count();
        $data['livrables_manquants_count'] = $manquants->count();
        $data['realisation_ua_projets_count'] = $rtUaProjetsCount;
        $data['realisation_ua_prototypes_count'] = $rtUaPrototypesCount;
        $data['is_prototype_evaluation'] = $isPrototypeEvaluation;
        $data['is_projet_evaluation'] = $isProjetEvaluation;
        $data['has_ua_evaluation'] = $isPrototypeEvaluation || $isProjetEvaluation;
        $data['ua_evaluation_type'] = $isPrototypeEvaluation
            ? 'prototype'
            : ($isProjetEvaluation ? 'projet' : null);
        $data['livrables_visibles'] = $livrablesVisibles;
        $data['cache_nombre_revisions'] = (int) ($item->cache_nombre_revisions ?? 0);
        $data['revisions_before_priority'] = $revisionsBefore;
        $data['previous_task_etat'] = $rtPrecedente ? [
            'titre' => (string) ($rtPrecedente->tache?->titre ?? ''),
            'etat_nom' => (string) ($rtPrecedente->etatRealisationTache?->nom ?? '—'),
        ] : null;
        $data['equipes_apprenant'] = $equipesApprenant->map(static fn ($eq) => [
            'id' => (int) $eq->id,
            'nom' => (string) $eq->nom,
            'color' => $eq->sysColor?->hex ?? '#6c757d',
            'color_slug' => SysColorThemeResolver::resolveSlug($eq->sysColor),
        ])->values()->all();
        $data['equipe_color'] = $equipeColor;
        $data['equipe_color_slug'] = $equipeColorSlug;
        $data['inactivite_info'] = $inactiviteInfo;
        $data['etat_options_by_workflow'] = $etatOptionsByWorkflow;

        $data['livrables_url'] = ($livrablesAttendus->isNotEmpty() && $projetId && $item->realisation_projet_id && Route::has('livrablesRealisations.index'))
            ? route('livrablesRealisations.index', [
                'realisation_projet_id' => $item->realisation_projet_id,
            ])
            : null;

        $activeRoleService = app(ActiveRoleService::class);
        $isApprenantOnly = $user instanceof User
            && $activeRoleService->hasActiveUiRole($user, Role::APPRENANT_ROLE)
            && !$activeRoleService->hasActiveUiRole($user, [
                Role::FORMATEUR_ROLE,
                Role::ADMIN_FORMATEUR_ROLE,
                Role::RESPONSABLE_FORMATION_ROLE,
                'root',
                Role::EVALUATEUR_ROLE,
            ]);
        $isOwnerApprenant = $user instanceof User && (int) ($apprenant?->user_id) === (int) $user->id;
        $hasLivrableMutatePerm = $user instanceof User && (
            $activeRoleService->uiCan($user, 'create-livrablesRealisation')
            || $activeRoleService->uiCan($user, 'edit-livrablesRealisation')
        );
        $data['can_manage_livrables'] = $isApprenantOnly && $isOwnerApprenant && $hasLivrableMutatePerm;

        $data['projet_show_url'] = ($projetId && Route::has('projets.index'))
            ? route('projets.index', ['modal' => 'show', 'id' => $projetId])
            : null;

        return $data;
    }

    public function applyInlinePatch(Model $entity, array $changes, ?string $formRequestClass = null): Model
    {
        $updated = parent::applyInlinePatch($entity, $changes, $formRequestClass);

        return $updated->fresh($this->index_with_relations) ?? $updated;
    }

    /**
     * Incrémente le compteur dénormalisé de révisions lors d'un renvoi en correction.
     */
    public function incrementerNombreRevisions(RealisationTache $realisationTache): void
    {
        if (Schema::hasColumn('realisation_taches', 'cache_nombre_revisions')) {
            DB::table('realisation_taches')
                ->where('id', $realisationTache->id)
                ->increment('cache_nombre_revisions');
        }
    }

    /**
     * Enregistre l'horodatage d'entrée dans la file d'attente FIFO (Indicateur 05 — T_file).
     */
    public function enregistrerEntreeFileLiveCoding(RealisationTache $realisationTache): void
    {
        if (Schema::hasColumn('realisation_taches', 'cache_date_entree_file')) {
            DB::table('realisation_taches')
                ->where('id', $realisationTache->id)
                ->whereNull('cache_date_entree_file')
                ->update(['cache_date_entree_file' => now()]);
        }
    }

    /**
     * Enregistre le démarrage du Live Coding et calcule le délai d'attente en minutes (Indicateur 05 — T_file).
     */
    public function enregistrerPriseEnChargeLiveCoding(RealisationTache $realisationTache, ?string $sessionId = null): void
    {
        if (Schema::hasColumn('realisation_taches', 'cache_date_debut_live_coding')) {
            $now = now();
            $dateEntree = $realisationTache->cache_date_entree_file ?? $realisationTache->updated_at ?? $now;
            $delaiMinutes = max(0, (int) Carbon::parse($dateEntree)->diffInMinutes($now));

            $updates = [
                'cache_date_debut_live_coding' => $now,
                'cache_delai_attente_minutes' => $delaiMinutes,
            ];

            if ($sessionId && Schema::hasColumn('realisation_taches', 'cache_session_live_coding_id')) {
                $updates['cache_session_live_coding_id'] = $sessionId;
            }

            DB::table('realisation_taches')
                ->where('id', $realisationTache->id)
                ->update($updates);
        }
    }

    /**
     * Calcule le temps total passé à l'état « En cours » (IN_PROGRESS) depuis l'historique des transitions.
     *
     * @param array<string|int, array<int, array<string, mixed>>> $etatsMap
     * @return array{minutes: int, humain: string, sessions: int, en_cours: bool}
     */
    protected function computeWorkDurationStats(
        RealisationTache $item,
        array $etatsMap = [],
        ?int $formateurId = null,
        ?string $currentWorkflowCode = null
    ): array {
        $inProgressNames = ['en cours', 'in_progress'];
        $etatsSources = [];
        if ($formateurId && isset($etatsMap[(string) $formateurId])) {
            $etatsSources[] = $etatsMap[(string) $formateurId];
        }
        if (isset($etatsMap['__default__'])) {
            $etatsSources[] = $etatsMap['__default__'];
        }
        foreach ($etatsSources as $source) {
            foreach ($source as $meta) {
                if (($meta['workflow_code'] ?? null) === WorkflowTacheEnum::IN_PROGRESS->value && !empty($meta['nom'])) {
                    $inProgressNames[] = mb_strtolower(trim((string) $meta['nom']));
                }
            }
        }
        $inProgressNames = array_values(array_unique($inProgressNames));

        $histories = ($item->historiqueRealisationTaches ?? collect())
            ->filter(static fn ($h) => !empty($h->dateModification) && !empty($h->changement))
            ->sortBy(static fn ($h): array => [
                Carbon::parse($h->dateModification)->timestamp,
                (int) ($h->id ?? 0),
            ])
            ->values();

        $totalSeconds = 0;
        $sessions = 0;
        $activeStart = null;

        foreach ($histories as $hist) {
            $raw = preg_replace('/<\s*\/?\s*br\s*\/?\s*>/i', "\n", (string) $hist->changement) ?? (string) $hist->changement;
            $plain = trim(strip_tags(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            if ($plain === '') {
                continue;
            }

            $stateName = null;
            foreach (explode("\n", $plain) as $line) {
                $line = trim($line);
                if (preg_match('/^(?:État|Etat)\s*:\s*(.+)$/iu', $line, $m)) {
                    $candidate = trim((string) preg_replace('/\s*\([^)]*\)\s*$/', '', trim($m[1])));
                    if ($candidate !== '') {
                        $stateName = mb_strtolower($candidate);
                    }
                    break;
                }
                if (preg_match('/Passage\s+à\s+([^\.\(\n]+)/iu', $line, $m)) {
                    $candidate = trim((string) preg_replace('/\s+depuis\s+.+$/iu', '', trim($m[1])));
                    if ($candidate !== '') {
                        $stateName = mb_strtolower($candidate);
                    }
                    break;
                }
            }

            if ($stateName === null) {
                continue;
            }

            $entryTime = Carbon::parse($hist->dateModification);
            $isInProgressEntry = in_array($stateName, $inProgressNames, true);

            if ($isInProgressEntry) {
                if ($activeStart === null) {
                    $activeStart = $entryTime;
                    $sessions++;
                }
            } elseif ($activeStart !== null) {
                $totalSeconds += max(0, (int) $activeStart->diffInSeconds($entryTime, false));
                $activeStart = null;
            }
        }

        $isCurrentlyInProgress = ($currentWorkflowCode === WorkflowTacheEnum::IN_PROGRESS->value);
        if ($isCurrentlyInProgress) {
            if ($activeStart === null) {
                $fallback = $item->dateDebut ?? $item->updated_at;
                if ($fallback) {
                    $activeStart = Carbon::parse($fallback);
                    $sessions = max(1, $sessions);
                }
            }
            if ($activeStart !== null) {
                $totalSeconds += max(0, (int) $activeStart->diffInSeconds(Carbon::now(), false));
            }
        } elseif ($activeStart !== null) {
            $closeAt = $item->dateFin
                ? Carbon::parse($item->dateFin)
                : ($item->updated_at ? Carbon::parse($item->updated_at) : $activeStart);
            $totalSeconds += max(0, (int) $activeStart->diffInSeconds($closeAt, false));
        }

        $minutes = (int) round($totalSeconds / 60);
        $humain = app(\Modules\PkgRealisationTache\Services\SeanceService::class)->formatDuree($minutes);

        return [
            'minutes' => $minutes,
            'humain' => $humain,
            'sessions' => $sessions,
            'en_cours' => $isCurrentlyInProgress,
        ];
    }

    protected function formatCleanTacheTitle(string $rawTitle, ?TypeChapitreEnum $typeChapitreEnum = null): string
    {
        return \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle($rawTitle, $typeChapitreEnum?->label());
    }

    protected function sanitizePlainText(?string $html): ?string
    {
        if ($html === null) {
            return null;
        }
        $clean = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')) ?? '');

        return $clean !== '' ? $clean : null;
    }

    protected function resolveLivrableIcon(string $natureNom): string
    {
        return [
            'code' => 'fas fa-code-branch',
            'rapport' => 'fas fa-file-alt',
            'présentation' => 'fas fa-chalkboard',
            'documentation' => 'fas fa-book',
            'prototype' => 'fas fa-cube',
            'vidéo' => 'fas fa-video',
            'diagramme' => 'fas fa-project-diagram',
            'test' => 'fas fa-vial',
            'code-chapitre' => 'fas fa-file-code',
        ][mb_strtolower(trim($natureNom))] ?? 'fas fa-file';
    }

    protected function normalizeLivrableLabel(string $value): string
    {
        $clean = mb_strtolower($value);
        $clean = preg_replace('/\s+/', '', $clean) ?? $clean;
        $translit = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $clean);
        if (is_string($translit)) {
            $clean = $translit;
        }

        return preg_replace('/[^a-z0-9]/', '', $clean) ?? $clean;
    }

    protected function resolveGithubDevUrl(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }
        $trimmed = trim($url);
        if (!preg_match('#^(https?://)?(www\.)?github\.com(/.*)?$#i', $trimmed)) {
            return null;
        }
        if (!preg_match('#^https?://#i', $trimmed)) {
            $trimmed = 'https://' . $trimmed;
        }

        return preg_replace('#^https?://(www\.)?github\.com#i', 'https://github.dev', $trimmed);
    }

    /**
     * Enregistre une note globale sur la tâche et la répartit proportionnellement (pas 0.25) sur ses UA.
     *
     * @return array<string, mixed>
     */
    public function repartirNoteGlobaleUa(RealisationTache $realisationTache, ?float $noteGlobale, ?string $uaType = null): array
    {
        $realisationTache->loadMissing('tache.phaseEvaluation', 'realisationProjet.affectationProjet.projet.mobilisationUas');
        $this->syncRealisationPrototypeEtProjetAvecMobilisations($realisationTache);

        $resolvedType = $uaType;
        if (!in_array($resolvedType, ['prototype', 'projet'], true)) {
            $resolvedType = $realisationTache->isPrototypeEvaluation()
                ? 'prototype'
                : ($realisationTache->isProjetEvaluation() ? 'projet' : null);
        }

        $units = $resolvedType === 'projet'
            ? $realisationTache->realisationUaProjets()->get()
            : $realisationTache->realisationUaPrototypes()->get();

        $baremeUaTotal = (float) $units->sum(static fn ($u) => max(0.0, (float) ($u->bareme ?? 0)));
        $tacheBareme = $realisationTache->tache?->note !== null ? (float) $realisationTache->tache->note : 0.0;
        $maxBareme = $baremeUaTotal > 0 ? $baremeUaTotal : $tacheBareme;

        $normalizedNote = $noteGlobale !== null ? round(max(0.0, $noteGlobale), 2) : null;
        if ($normalizedNote !== null && $maxBareme > 0) {
            $normalizedNote = min($normalizedNote, $maxBareme);
        }

        $affectedN3RtIds = [];
        DB::transaction(function () use ($realisationTache, $normalizedNote, $resolvedType, $units, &$affectedN3RtIds): void {
            $currentNormalized = $realisationTache->note !== null ? round((float) $realisationTache->note, 2) : null;
            if ($currentNormalized !== $normalizedNote) {
                $realisationTache->note = $normalizedNote;
                $realisationTache->saveQuietly();
            }

            if ($resolvedType === 'projet') {
                $realisationTache->setRelation('realisationUaProjets', $units);
                $affectedN3RtIds = $this->repartirNoteDansElements($units, $normalizedNote, true);
            } elseif ($resolvedType === 'prototype') {
                $realisationTache->setRelation('realisationUaPrototypes', $units);
                $affectedN3RtIds = $this->repartirNoteDansElements($units, $normalizedNote, true);
            }
        });

        // Déclencher 1 seul job asynchrone par tâche impactée (hors cascades N^2 bloquantes en HTTP)
        $userId = Auth::id();
        if ($userId) {
            $rtIdsToDispatch = array_values(array_unique(array_merge([(int) $realisationTache->id], $affectedN3RtIds)));
            foreach ($rtIdsToDispatch as $rtIdToDispatch) {
                $token = \Modules\Core\App\Manager\JobManager::initJob(
                    'updatedObserverJob',
                    'realisationTache',
                    'PkgRealisationTache',
                    $rtIdToDispatch,
                    ['note']
                )->getToken();
                if ($token) {
                    dispatch(new \Modules\Core\App\Jobs\TraitementCrudJob(
                        (int) $userId,
                        'PkgRealisationTache',
                        'RealisationTache',
                        'updatedObserverJob',
                        $rtIdToDispatch,
                        $token
                    ));
                }
            }
        }

        return [
            'note' => $realisationTache->note !== null ? (float) $realisationTache->note : null,
            'bareme' => $maxBareme,
            'ua_type' => $resolvedType,
            'count' => $units->count(),
        ];
    }
}
