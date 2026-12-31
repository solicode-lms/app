<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\SituationPedagogiqueService;
use Modules\PkgRealisationTache\Services\WorkflowTacheService;

/**
 * Trait dédié aux requêtes de consultation (Getters), tris et filtres stateless de RealisationTache.
 */
trait RealisationTacheGetterTrait
{
    public const SITUATION_TRAVAIL        = SituationPedagogiqueService::SITUATION_TRAVAIL;
    public const SITUATION_BLOCAGE        = SituationPedagogiqueService::SITUATION_BLOCAGE;
    public const SITUATION_ATTENTE        = SituationPedagogiqueService::SITUATION_ATTENTE;
    public const SITUATION_TERMINEE       = SituationPedagogiqueService::SITUATION_TERMINEE;
    public const SITUATION_PAUSE_ABSENCE  = SituationPedagogiqueService::SITUATION_PAUSE_ABSENCE;
    public const SITUATION_INACTIF_SEANCE = SituationPedagogiqueService::SITUATION_INACTIF_SEANCE;
    public const SITUATION_INACTIF_JOUR   = SituationPedagogiqueService::SITUATION_INACTIF_JOUR;
    public const SITUATION_CUSTOM         = SituationPedagogiqueService::SITUATION_CUSTOM;

    public const SITUATION_WORKFLOW_MAP = SituationPedagogiqueService::SITUATION_WORKFLOW_MAP;

    /**
     * Compatibilité V1 -> V3 : enrichit les données lorsqu'un écran parent V1 appelle `prepareDataForIndexView`.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function prepareDataForIndexView(array $params = []): array
    {
        $baseData = parent::prepareDataForIndexView($params);

        $rawItems = $baseData['realisationTaches_data'] ?? collect();
        $collection = $rawItems instanceof LengthAwarePaginator ? $rawItems->getCollection() : collect($rawItems);

        if ($collection instanceof \Illuminate\Database\Eloquent\Collection) {
            $collection->loadMissing([
                'realisationProjet.apprenant.equipeProjets.sysColor',
                'realisationProjet.affectationProjet',
                'tache.equipeProjet.sysColor',
            ]);
        }

        $projetIds = $collection->pluck('realisation_projet_id')->filter()->unique()->values();

        $revisionsGrouped = $projetIds->isNotEmpty()
            ? RealisationTache::query()
                ->whereHas('etatRealisationTache.workflowTache', static fn ($q) => $q->where('code', WorkflowTacheEnum::REVISION_NECESSAIRE->value))
                ->whereIn('realisation_projet_id', $projetIds)
                ->with(['tache', 'etatRealisationTache.workflowTache'])
                ->get()
                ->groupBy('realisation_projet_id')
            : collect();

        $previousTasksGrouped = $projetIds->isNotEmpty()
            ? RealisationTache::query()
                ->whereIn('realisation_projet_id', $projetIds)
                ->with(['tache', 'etatRealisationTache.workflowTache'])
                ->get()
                ->groupBy('realisation_projet_id')
            : collect();

        $workflowTachesList = (new WorkflowTacheService())->all();

        $activeFilters = is_array($params['filters'] ?? null) ? $params['filters'] : $this->getActiveFilters();
        $situation = $activeFilters['situation_pedagogique']
            ?? request('filter.realisationTache.situation_pedagogique')
            ?? request('situation_pedagogique');

        if ($situation === self::SITUATION_INACTIF_SEANCE || $situation === self::SITUATION_INACTIF_JOUR) {
            $mode = ($situation === self::SITUATION_INACTIF_JOUR) ? 'jour' : 'seance';
            $inactiviteData = $this->getInactiviteData($mode, $activeFilters);
            $baseData['inactiviteMetadata'] = $inactiviteData['metadata'];
            $baseData['inactiviteResume'] = $inactiviteData['resume'];
            $baseData['inactiviteSeanceNom'] = $inactiviteData['seance_nom'];
        } else {
            $baseData['inactiviteMetadata'] = [];
            $baseData['inactiviteResume'] = null;
            $baseData['inactiviteSeanceNom'] = null;
        }

        $baseData['revisionsBeforePriorityGrouped'] = $revisionsGrouped;
        $baseData['previousTasksGrouped'] = $previousTasksGrouped;
        $baseData['workflowTachesList'] = $workflowTachesList;
        $baseData['situationWorkflowMap'] = self::SITUATION_WORKFLOW_MAP;

        if (isset($baseData['realisationTache_compact_value']) && is_array($baseData['realisationTache_compact_value'])) {
            $baseData['realisationTache_compact_value']['revisionsBeforePriorityGrouped'] = $revisionsGrouped;
            $baseData['realisationTache_compact_value']['previousTasksGrouped'] = $previousTasksGrouped;
            $baseData['realisationTache_compact_value']['workflowTachesList'] = $workflowTachesList;
            $baseData['realisationTache_compact_value']['situationWorkflowMap'] = self::SITUATION_WORKFLOW_MAP;
            $baseData['realisationTache_compact_value']['inactiviteMetadata'] = $baseData['inactiviteMetadata'];
            $baseData['realisationTache_compact_value']['inactiviteResume'] = $baseData['inactiviteResume'];
            $baseData['realisationTache_compact_value']['inactiviteSeanceNom'] = $baseData['inactiviteSeanceNom'];
        }

        return $baseData;
    }

    /**
     * Construit la requête pour récupérer les réalisations de tâches
     * en état "REVISION_NECESSAIRE" et priorité inférieure.
     */
    protected function revisionsBeforePriorityQuery(int $realisationTacheId): Builder
    {
        $current = RealisationTache::findOrFail($realisationTacheId);
        $projectId = $current->realisation_projet_id;
        $priorityOrdre = $current->tache->priorite ?? 0;

        return RealisationTache::query()
            ->where('realisation_projet_id', $projectId)
            ->where('id', '<>', $realisationTacheId)
            ->whereHas('etatRealisationTache.workflowTache', function (Builder $q) {
                $q->where('code', WorkflowTacheEnum::REVISION_NECESSAIRE->value);
            })
            ->whereHas('tache', function (Builder $q) use ($priorityOrdre) {
                $q->where('priorite', '<', $priorityOrdre);
            });
    }

    /**
     * Récupère la liste des réalisations avant priorité.
     *
     * @return Collection<int, RealisationTache>
     */
    public function getRevisionsNecessairesBeforePriority(int $realisationTacheId): Collection
    {
        return $this->revisionsBeforePriorityQuery($realisationTacheId)
            ->with(['tache', 'etatRealisationTache.workflowTache'])
            ->get();
    }

    /**
     * Tri par défaut :
     * 1. Ordre de tâche croissant
     * 2. Date de fin de l'affectation décroissante
     * 3. ID réalisation de tâche croissant
     */
    public function defaultSort($query)
    {
        return $query
            ->leftJoin('realisation_projets as sort_rp', 'realisation_taches.realisation_projet_id', '=', 'sort_rp.id')
            ->leftJoin('affectation_projets as sort_ap', 'sort_rp.affectation_projet_id', '=', 'sort_ap.id')
            ->leftJoin('taches as sort_tache', 'realisation_taches.tache_id', '=', 'sort_tache.id')
            ->orderBy('sort_tache.ordre', 'asc')
            ->orderBy('sort_ap.date_fin', 'desc')
            ->orderBy('realisation_taches.id', 'asc')
            ->select('realisation_taches.*');
    }

    /**
     * Applique le tri sécurisé V3 en gérant les jointures relationnelles (`tache_ordre`, `tache_id`, `etat_realisation_tache_id`, `nombre_livrables`).
     */
    public function applySort($query, $sortFields)
    {
        if (empty($sortFields) || !is_array($sortFields)) {
            return $this->defaultSort($query);
        }

        $table = $this->model->getTable();
        $applied = false;

        foreach ($sortFields as $field => $direction) {
            $dir = strtolower((string) $direction) === 'asc' ? 'asc' : 'desc';

            if ($field === 'tache_ordre' || $field === 'taches.ordre') {
                $query
                    ->leftJoin('realisation_projets as sort_rp', "{$table}.realisation_projet_id", '=', 'sort_rp.id')
                    ->leftJoin('affectation_projets as sort_ap', 'sort_rp.affectation_projet_id', '=', 'sort_ap.id')
                    ->leftJoin('taches as sort_tache', "{$table}.tache_id", '=', 'sort_tache.id')
                    ->orderBy('sort_tache.ordre', $dir)
                    ->orderBy('sort_ap.date_fin', 'desc')
                    ->orderBy("{$table}.id", 'asc')
                    ->addSelect("{$table}.*");
                $applied = true;
                continue;
            }

            if ($field === 'tache_id') {
                $query
                    ->leftJoin('taches as sort_taches', "{$table}.tache_id", '=', 'sort_taches.id')
                    ->orderBy('sort_taches.priorite', $dir)
                    ->orderBy('sort_taches.ordre', $dir)
                    ->addSelect("{$table}.*");
                $applied = true;
                continue;
            }

            if ($field === 'etat_realisation_tache_id') {
                $query
                    ->leftJoin('etat_realisation_taches as sort_ert', "{$table}.etat_realisation_tache_id", '=', 'sort_ert.id')
                    ->leftJoin('workflow_taches as sort_wt', 'sort_ert.workflow_tache_id', '=', 'sort_wt.id')
                    ->orderBy('sort_wt.ordre', $dir)
                    ->orderBy('sort_ert.ordre', $dir)
                    ->addSelect("{$table}.*");
                $applied = true;
                continue;
            }

            if ($field === 'nombre_livrables') {
                $query->orderByRaw(
                    '(SELECT COUNT(*) FROM livrables_realisations lr '
                    . 'JOIN livrables l ON l.id = lr.livrable_id '
                    . 'JOIN livrable_tache lt ON lt.livrable_id = l.id '
                    . "WHERE lt.tache_id = {$table}.tache_id "
                    . "AND lr.realisation_projet_id = {$table}.realisation_projet_id) "
                    . ($dir === 'asc' ? 'ASC' : 'DESC')
                );
                $applied = true;
                continue;
            }

            if ($field === 'updated_at' || $field === 'created_at') {
                $query->orderBy("{$table}.{$field}", $dir);
                $applied = true;
                continue;
            }

            if ($this->applySortByPath($query, $field, $dir)) {
                $applied = true;
                continue;
            }

            if (in_array($field, $this->getFieldsSortable(), true)) {
                $query->orderBy("{$table}.{$field}", $dir);
                $applied = true;
            }
        }

        return $applied ? $query : $this->defaultSort($query);
    }

    /**
     * Vérifie l'existence d'une réalisation de tâche pour une tâche et une réalisation de projet données.
     */
    public function existsForTacheAndProject(int $tacheId, int $realisationProjetId): bool
    {
        return $this->model->newQuery()->where([
            'tache_id' => $tacheId,
            'realisation_projet_id' => $realisationProjetId,
        ])->exists();
    }

    /**
     * Normalise les clés de filtres (notamment underscores convertis par PHP depuis les points URL).
     *
     * @param array<string, mixed> $filterVariables
     * @return array<string, mixed>
     */
    protected function normalizeFilterVariables(array $filterVariables): array
    {
        $aliases = [
            'RealisationProjet_Affectation_projet_id' => 'RealisationProjet.Affectation_projet_id',
            'RealisationProjet_AffectationProjet_Groupe_Filiere_id' => 'RealisationProjet.AffectationProjet.Groupe.Filiere_id',
            'RealisationProjet_AffectationProjet_Groupe_id' => 'RealisationProjet.AffectationProjet.Groupe_id',
            'RealisationProjet_Apprenant_id' => 'RealisationProjet.Apprenant_id',
            'etatRealisationTache_WorkflowTache_Code' => 'etatRealisationTache.WorkflowTache.Code',
            'tache_equipe_projet_id' => 'tache.equipe_projet_id',
        ];

        $normalized = [];
        foreach ($filterVariables as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $canonicalKey = $aliases[$key] ?? $key;
            $normalized[$canonicalKey] = $value;
        }

        return $normalized;
    }

    /**
     * Applique les filtres stateless sur la requête RealisationTache.
     */
    public function filter(Builder $builder, $model, array $filterVariables): void
    {
        $filterVariables = $this->normalizeFilterVariables($filterVariables);

        $equipeProjetId = $filterVariables['tache.equipe_projet_id']
            ?? $filterVariables['equipe_projet_id']
            ?? null;
        if (!empty($equipeProjetId)) {
            unset($filterVariables['tache.equipe_projet_id'], $filterVariables['equipe_projet_id']);

            $equipe = EquipeProjet::with('apprenants')->find((int) $equipeProjetId);
            $apprenantIds = $equipe ? $equipe->apprenants->pluck('id')->toArray() : [];

            if (!empty($apprenantIds)) {
                $builder->where(function (Builder $query) use ($equipeProjetId, $apprenantIds) {
                    $query->whereHas('realisationProjet', function ($rp) use ($apprenantIds) {
                        $rp->whereIn('apprenant_id', $apprenantIds);
                    })->whereHas('tache', function ($q) use ($equipeProjetId) {
                        $q->where(function ($sq) use ($equipeProjetId) {
                            $sq->where('equipe_projet_id', $equipeProjetId)
                                ->orWhereNull('equipe_projet_id');
                        });
                    });
                });
            } else {
                $builder->whereRaw('1 = 0');
            }
        }

        // --- FILTRE SITUATION PEDAGOGIQUE ET ETATS PERSONNALISES ---
        $situation = $filterVariables['situation_pedagogique'] ?? null;
        $customEtats = $filterVariables['custom_etats'] ?? null;
        unset($filterVariables['situation_pedagogique'], $filterVariables['custom_etats']);

        if (!empty($situation)) {
            $customEtatsArray = is_array($customEtats)
                ? $customEtats
                : (empty($customEtats) ? [] : explode(',', (string) $customEtats));
            $customEtatsArray = array_values(array_filter(array_map('trim', $customEtatsArray)));

            if (
                $situation === self::SITUATION_INACTIF_SEANCE
                || $situation === self::SITUATION_INACTIF_JOUR
            ) {
                $mode = ($situation === self::SITUATION_INACTIF_JOUR) ? 'jour' : 'seance';
                $this->lastInactiviteData = $this->getInactiviteData($mode, $filterVariables);
            } else {
                $this->lastInactiviteData = null;
            }

            app(SituationPedagogiqueService::class)->applySituationFilter(
                $builder,
                (string) $situation,
                $customEtatsArray,
                $filterVariables
            );

            unset($filterVariables['etat_realisation_tache_id']);
            unset($filterVariables['etatRealisationTache.WorkflowTache.Code']);
        } else {
            $this->lastInactiviteData = null;
        }

        parent::filter($builder, $model, $filterVariables);
    }

    /**
     * Analyse et détecte les apprenants inactifs durant la séance en cours ou la journée.
     *
     * @param array<string, mixed> $activeFilters
     * @return array{target_tache_ids: int[], metadata: array, resume: string, seance_nom: string, nb_inactifs: int}
     */
    public function getInactiviteData(string $mode = 'seance', array $activeFilters = []): array
    {
        return app(SituationPedagogiqueService::class)->getInactiviteData($mode, $activeFilters);
    }
}
