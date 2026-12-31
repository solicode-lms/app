<?php

namespace Modules\PkgRealisationTache\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Models\EquipeProjet;
use Modules\PkgRealisationProjets\Models\AffectationProjet;

/**
 * Service métier dédié à l'analyse analytique de l'inactivité des apprenants.
 */
class InactivitePedagogiqueService
{
    /** @var array Cache mémoire des calculs d'inactivité par requête */
    protected array $cachedInactiviteData = [];

    /**
     * Analyse et détecte les apprenants inactifs durant la séance en cours ou la journée,
     * et identifie pour chacun leur tâche de travail prioritaire avec métadonnées d'inactivité.
     *
     * @param string $mode 'seance' ou 'jour'
     * @param array $activeFilters Filtres contextuels actifs
     * @return array{target_tache_ids: int[], metadata: array, resume: string, seance_nom: string, nb_inactifs: int}
     */
    public function getInactiviteData(string $mode = 'seance', array $activeFilters = []): array
    {
        $seanceService = new SeanceService();

        if ($mode === 'jour') {
            [$start, $end] = $seanceService->getTodayTimeRange();
            $seanceNom = __('Journée en cours') . ' (' . __('depuis') . ' ' . $start->format('H:i') . ')';
        } else {
            $seance = $seanceService->getLastOrCurrentSeance();
            [$start, $end] = $seanceService->getSeanceTimeRange($seance);
            $seanceNom = $seance['nom'];
        }

        // Récupération des filtres contextuels
        $affectationProjetId = $activeFilters['RealisationProjet.Affectation_projet_id']
            ?? $activeFilters['RealisationProjet_Affectation_projet_id']
            ?? $activeFilters['affectation_projet_id']
            ?? request('filter.realisationTache.RealisationProjet.Affectation_projet_id')
            ?? request('RealisationProjet.Affectation_projet_id');

        $groupeId = $activeFilters['RealisationProjet.AffectationProjet.Groupe_id']
            ?? $activeFilters['RealisationProjet_AffectationProjet_Groupe_id']
            ?? $activeFilters['groupe_id']
            ?? request('filter.realisationTache.RealisationProjet.AffectationProjet.Groupe_id')
            ?? request('RealisationProjet.AffectationProjet.Groupe_id');

        $filiereId = $activeFilters['RealisationProjet.AffectationProjet.Groupe.Filiere_id']
            ?? $activeFilters['RealisationProjet_AffectationProjet_Groupe_Filiere_id']
            ?? $activeFilters['filiere_id']
            ?? request('filter.realisationTache.RealisationProjet.AffectationProjet.Groupe.Filiere_id');

        $equipeProjetId = $activeFilters['tache.equipe_projet_id']
            ?? $activeFilters['equipe_projet_id']
            ?? request('filter.realisationTache.tache.equipe_projet_id')
            ?? request('tache.equipe_projet_id');

        $targetApprenantId = $activeFilters['RealisationProjet.Apprenant_id']
            ?? $activeFilters['RealisationProjet_Apprenant_id']
            ?? $activeFilters['apprenant_id']
            ?? request('filter.realisationTache.RealisationProjet.Apprenant_id');

        $explicitFormateurId = isset($activeFilters['formateur_id']) && $activeFilters['formateur_id'] !== null
            ? (int) $activeFilters['formateur_id']
            : null;
        $filterGroupeIds = array_values(array_filter(array_map('intval', (array) ($activeFilters['groupe_ids'] ?? []))));
        $filterProjetIds = array_values(array_filter(array_map('intval', (array) ($activeFilters['projet_ids'] ?? []))));

        $cacheKey = $mode . '_' . md5(json_encode([
            $affectationProjetId,
            $groupeId,
            $filiereId,
            $equipeProjetId,
            $targetApprenantId,
            $explicitFormateurId,
            $filterGroupeIds,
            $filterProjetIds,
        ]));
        if (isset($this->cachedInactiviteData[$cacheKey])) {
            return $this->cachedInactiviteData[$cacheKey];
        }

        // 1. Apprenants ayant enregistré au moins un changement d'état sur la période (par l'apprenant lui-même)
        $activeApprenantIds = HistoriqueRealisationTache::query()
            ->whereBetween('historique_realisation_taches.dateModification', [$start, $end])
            ->join('realisation_taches', 'historique_realisation_taches.realisation_tache_id', '=', 'realisation_taches.id')
            ->join('realisation_projets', 'realisation_taches.realisation_projet_id', '=', 'realisation_projets.id')
            ->join('apprenants', 'realisation_projets.apprenant_id', '=', 'apprenants.id')
            ->whereColumn('historique_realisation_taches.user_id', '=', 'apprenants.user_id')
            ->pluck('realisation_projets.apprenant_id')
            ->unique()->toArray();

        // 2. Périmètre des apprenants supervisés selon le formateur / rôle (sans sous-requêtes N+1)
        $user = Auth::user();
        $resolvedFormateurId = $explicitFormateurId;
        if ($resolvedFormateurId === null && $user && ($user->hasRole(Role::FORMATEUR_ROLE) || $user->hasRole(Role::ADMIN_FORMATEUR_ROLE)) && !$user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root'])) {
            $resolvedFormateurId = session('formateur_id') ?: $user->formateur?->id;
        }

        if ($resolvedFormateurId !== null) {
            $formateurGroupeIds = Formateur::find($resolvedFormateurId)?->groupes()->pluck('groupes.id')->all() ?? [];
            $supervisedApprenantIds = !empty($formateurGroupeIds)
                ? DB::table('apprenant_groupe')->whereIn('groupe_id', $formateurGroupeIds)->distinct()->pluck('apprenant_id')->all()
                : [];
        } elseif ($user && $user->hasRole(Role::APPRENANT_ROLE) && !$user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root'])) {
            $apprenantIdSession = session('apprenant_id') ?: $user->apprenant?->id;
            $supervisedApprenantIds = $apprenantIdSession
                ? (new ApprenantService())->getApprenantsDeGroupe($apprenantIdSession)->pluck('id')->all()
                : [];
        } else {
            $supervisedApprenantIds = DB::table('apprenants')->where('actif', 1)->pluck('id')->all();
        }

        if (empty($supervisedApprenantIds) && $resolvedFormateurId === null) {
            $supervisedApprenantIds = DB::table('realisation_projets')->distinct()->pluck('apprenant_id')->all();
        }

        // 3. Application des filtres contextuels
        if (!empty($targetApprenantId)) {
            $supervisedApprenantIds = array_values(array_intersect($supervisedApprenantIds, [(int) $targetApprenantId]));
        }
        if (!empty($affectationProjetId)) {
            $affectationApprenants = RealisationProjet::where('affectation_projet_id', $affectationProjetId)->pluck('apprenant_id')->unique()->toArray();
            if (empty($affectationApprenants)) {
                $affectation = AffectationProjet::find($affectationProjetId);
                $affectationApprenants = $affectation?->groupe?->apprenants->pluck('id')->toArray() ?? [];
            }
            $supervisedApprenantIds = array_values(array_intersect($supervisedApprenantIds, $affectationApprenants));
        }
        if (!empty($filterGroupeIds) && !empty($supervisedApprenantIds)) {
            $groupeApprenants = DB::table('apprenant_groupe')->whereIn('groupe_id', $filterGroupeIds)->distinct()->pluck('apprenant_id')->all();
            $supervisedApprenantIds = array_values(array_intersect($supervisedApprenantIds, $groupeApprenants));
        }
        if (!empty($filterProjetIds) && !empty($supervisedApprenantIds)) {
            $projetApprenants = DB::table('realisation_projets as rp')
                ->join('affectation_projets as ap', 'rp.affectation_projet_id', '=', 'ap.id')
                ->whereIn('ap.projet_id', $filterProjetIds)
                ->distinct()
                ->pluck('rp.apprenant_id')
                ->all();
            $supervisedApprenantIds = array_values(array_intersect($supervisedApprenantIds, $projetApprenants));
        }
        if (!empty($groupeId) && empty($affectationProjetId)) {
            $supervisedApprenantIds = array_values(array_intersect($supervisedApprenantIds, DB::table('apprenants')->where('groupe_id', $groupeId)->pluck('id')->all()));
        }
        if (!empty($filiereId) && empty($groupeId) && empty($affectationProjetId)) {
            $supervisedApprenantIds = array_values(array_intersect(
                $supervisedApprenantIds,
                DB::table('apprenants as a')->join('groupes as g', 'a.groupe_id', '=', 'g.id')->where('g.filiere_id', $filiereId)->pluck('a.id')->all()
            ));
        }
        if (!empty($equipeProjetId)) {
            $equipe = EquipeProjet::with('apprenants')->find($equipeProjetId);
            $supervisedApprenantIds = array_values(array_intersect($supervisedApprenantIds, $equipe ? $equipe->apprenants->pluck('id')->toArray() : []));
        }

        // 4. Déduction des apprenants inactifs et calcul en lot (zéro N+1)
        $inactiveApprenantIds = array_values(array_diff($supervisedApprenantIds, $activeApprenantIds));
        $targetTaches = [];
        $metadataByTacheId = [];
        $now = Carbon::now();

        if (!empty($inactiveApprenantIds)) {
            $priorityTaskIdByApprenant = $this->findPrioritaryTasksForInactiveApprenants(
                $inactiveApprenantIds,
                $affectationProjetId ? (int) $affectationProjetId : null,
                $equipeProjetId ? (int) $equipeProjetId : null,
                $filterProjetIds
            );

            $inactiveWithTaskIds = array_keys($priorityTaskIdByApprenant);
            $lastHistoryDates = [];
            if (!empty($inactiveWithTaskIds)) {
                $apprenantUsers = DB::table('apprenants')
                    ->whereIn('id', $inactiveWithTaskIds)
                    ->pluck('user_id', 'id');

                $lastHistWithUser = DB::table('historique_realisation_taches as hrt')
                    ->join('realisation_taches as rt', 'hrt.realisation_tache_id', '=', 'rt.id')
                    ->join('realisation_projets as rp', 'rt.realisation_projet_id', '=', 'rp.id')
                    ->join('apprenants as a', 'rp.apprenant_id', '=', 'a.id')
                    ->whereIn('rp.apprenant_id', $inactiveWithTaskIds)
                    ->whereNotNull('a.user_id')
                    ->whereColumn('hrt.user_id', '=', 'a.user_id')
                    ->groupBy('rp.apprenant_id')
                    ->selectRaw('rp.apprenant_id, MAX(hrt.dateModification) as last_date')
                    ->pluck('last_date', 'apprenant_id')
                    ->all();

                $noUserApprenantIds = [];
                foreach ($inactiveWithTaskIds as $aid) {
                    if (empty($apprenantUsers[$aid])) {
                        $noUserApprenantIds[] = $aid;
                    }
                }
                $lastHistWithoutUser = [];
                if (!empty($noUserApprenantIds)) {
                    $lastHistWithoutUser = DB::table('historique_realisation_taches as hrt')
                        ->join('realisation_taches as rt', 'hrt.realisation_tache_id', '=', 'rt.id')
                        ->join('realisation_projets as rp', 'rt.realisation_projet_id', '=', 'rp.id')
                        ->whereIn('rp.apprenant_id', $noUserApprenantIds)
                        ->groupBy('rp.apprenant_id')
                        ->selectRaw('rp.apprenant_id, MAX(hrt.dateModification) as last_date')
                        ->pluck('last_date', 'apprenant_id')
                        ->all();
                }

                $lastHistoryDates = $lastHistWithUser + $lastHistWithoutUser;
            }

            $sessionCalc = app(\Modules\PkgAbsences\Services\SessionTimeCalculatorService::class);
            foreach ($priorityTaskIdByApprenant as $apprenantId => $rtId) {
                $rawLastDate = $lastHistoryDates[$apprenantId] ?? null;

                if ($rawLastDate) {
                    $derniereDate = Carbon::parse($rawLastDate);
                    $dureeMinutes = max(0, $sessionCalc->diffSessionMinutes($derniereDate, $now));
                    $dernierChangementStr = $derniereDate->isToday() ? $derniereDate->format('H:i') : $derniereDate->format('d/m/Y H:i');
                    $dateExacteStr = $derniereDate->format('d/m/Y H:i:s');
                } else {
                    $dureeMinutes = max(0, $sessionCalc->diffSessionMinutes($start, $now));
                    $dernierChangementStr = __('Aucun événement');
                    $dateExacteStr = __('Aucun événement enregistré par l\'apprenant');
                }

                $gravite = ($dureeMinutes >= 75) ? 'danger' : (($dureeMinutes >= 30) ? 'warning' : 'info');
                $targetTaches[$rtId] = $dureeMinutes;
                $metadataByTacheId[$rtId] = [
                    'duree_minutes' => $dureeMinutes,
                    'duree_formatee' => $seanceService->formatDuree($dureeMinutes),
                    'dernier_changement' => $dernierChangementStr,
                    'date_exacte' => $dateExacteStr,
                    'seance_nom' => $seanceNom,
                    'gravite' => $gravite,
                    'apprenant_id' => $apprenantId,
                ];
            }
        }

        arsort($targetTaches);
        $sortedTacheIds = array_keys($targetTaches);
        $nbInactifs = count($sortedTacheIds);

        $result = [
            'target_tache_ids' => $sortedTacheIds,
            'metadata' => $metadataByTacheId,
            'resume' => trans_choice('{0} Aucun apprenant inactif|{1} :count apprenant inactif détecté (:seance)|[2,*] :count apprenants inactifs détectés (:seance)', $nbInactifs, ['count' => $nbInactifs, 'seance' => $seanceNom]),
            'seance_nom' => $seanceNom,
            'nb_inactifs' => $nbInactifs,
        ];

        $this->cachedInactiviteData[$cacheKey] = $result;
        return $result;
    }

    /**
     * Identifie la tâche prioritaire d'un apprenant inactif selon les règles métier Solicode :
     * 1. Tâche en cours de travail (IN_PROGRESS, REVISION_NECESSAIRE, BESOIN_AIDE, PAUSED, ABSENT)
     * 2. Première tâche TODO ordonnée
     * 3. Dernière tâche mise à jour
     *
     * @param int $apprenantId
     * @param int|null $affectationProjetId
     * @param int|null $equipeProjetId
     * @return RealisationTache|null
     */
    public function findPrioritaryTaskForInactiveApprenant(int $apprenantId, ?int $affectationProjetId = null, ?int $equipeProjetId = null): ?RealisationTache
    {
        $baseTaskQuery = function() use ($apprenantId, $affectationProjetId, $equipeProjetId) {
            $q = RealisationTache::query()->whereHas('realisationProjet', function ($rq) use ($apprenantId, $affectationProjetId) {
                $rq->where('apprenant_id', $apprenantId);
                if (!empty($affectationProjetId)) {
                    $rq->where('affectation_projet_id', $affectationProjetId);
                }
            });

            if (!empty($equipeProjetId)) {
                $q->whereHas('tache', function ($tq) use ($equipeProjetId) {
                    $tq->where('equipe_projet_id', $equipeProjetId)->orWhereNull('equipe_projet_id');
                });
            }
            return $q;
        };

        // Priorité 1 : Tâche en cours de travail ou absence
        $tache = $baseTaskQuery()->whereHas('etatRealisationTache.workflowTache', function ($q) {
            $q->whereIn('code', [
                WorkflowTacheEnum::IN_PROGRESS->value,
                WorkflowTacheEnum::REVISION_NECESSAIRE->value,
                WorkflowTacheEnum::BESOIN_AIDE->value,
                WorkflowTacheEnum::PAUSED->value,
                WorkflowTacheEnum::ABSENT->value,
            ]);
        })->first();

        // Priorité 2 : Première tâche TODO à faire
        if (!$tache) {
            $tache = $baseTaskQuery()->whereHas('etatRealisationTache.workflowTache', function ($q) {
                $q->where('code', WorkflowTacheEnum::TODO->value);
            })->join('taches', 'realisation_taches.tache_id', '=', 'taches.id')
              ->orderBy('taches.ordre', 'asc')
              ->select('realisation_taches.*')->first();
        }

        // Priorité 3 : Dernière tâche modifiée
        if (!$tache) {
            $tache = $baseTaskQuery()->latest('realisation_taches.updated_at')->first();
        }

        return $tache;
    }

    /**
     * Résout en une seule requête SQL l'ID de la tâche prioritaire pour un lot d'apprenants inactifs.
     *
     * @param array<int, int|string> $apprenantIds
     * @param array<int, int> $filterProjetIds
     * @return array<int, int> [apprenant_id => realisation_tache_id]
     */
    protected function findPrioritaryTasksForInactiveApprenants(
        array $apprenantIds,
        ?int $affectationProjetId = null,
        ?int $equipeProjetId = null,
        array $filterProjetIds = []
    ): array {
        if (empty($apprenantIds)) {
            return [];
        }

        $rows = DB::table('realisation_taches as rt')
            ->join('realisation_projets as rp', 'rt.realisation_projet_id', '=', 'rp.id')
            ->join('taches as t', 'rt.tache_id', '=', 't.id')
            ->leftJoin('etat_realisation_taches as ert', 'rt.etat_realisation_tache_id', '=', 'ert.id')
            ->leftJoin('workflow_taches as wt', 'ert.workflow_tache_id', '=', 'wt.id')
            ->whereIn('rp.apprenant_id', $apprenantIds)
            ->when(!empty($affectationProjetId), fn ($q) => $q->where('rp.affectation_projet_id', $affectationProjetId))
            ->when(!empty($filterProjetIds), function ($q) use ($filterProjetIds) {
                $q->whereIn('rp.affectation_projet_id', function ($sub) use ($filterProjetIds) {
                    $sub->select('id')->from('affectation_projets')->whereIn('projet_id', $filterProjetIds);
                });
            })
            ->when(!empty($equipeProjetId), function ($q) use ($equipeProjetId) {
                $q->where(fn ($sub) => $sub->where('t.equipe_projet_id', $equipeProjetId)->orWhereNull('t.equipe_projet_id'));
            })
            ->select([
                'rp.apprenant_id',
                'rt.id as rt_id',
                'wt.code as wt_code',
                't.ordre as tache_ordre',
                'rt.updated_at as rt_updated_at',
            ])
            ->get();

        $activeCodes = [
            WorkflowTacheEnum::IN_PROGRESS->value,
            WorkflowTacheEnum::REVISION_NECESSAIRE->value,
            WorkflowTacheEnum::BESOIN_AIDE->value,
            WorkflowTacheEnum::PAUSED->value,
            WorkflowTacheEnum::ABSENT->value,
        ];
        $bestByApprenant = [];

        foreach ($rows as $row) {
            $aid = (int) $row->apprenant_id;
            $code = (string) ($row->wt_code ?? '');
            $tier = in_array($code, $activeCodes, true) ? 1 : ($code === WorkflowTacheEnum::TODO->value ? 2 : 3);
            $ordre = $tier === 2 ? (int) ($row->tache_ordre ?? PHP_INT_MAX) : 0;
            $ts = $row->rt_updated_at ? strtotime((string) $row->rt_updated_at) : 0;

            if (!isset($bestByApprenant[$aid])) {
                $bestByApprenant[$aid] = ['tier' => $tier, 'ordre' => $ordre, 'ts' => $ts, 'rt_id' => (int) $row->rt_id];
                continue;
            }

            $cur = $bestByApprenant[$aid];
            $isBetter = ($tier < $cur['tier'])
                || ($tier === 2 && $cur['tier'] === 2 && $ordre < $cur['ordre'])
                || ($tier === 3 && $cur['tier'] === 3 && $ts > $cur['ts']);

            if ($isBetter) {
                $bestByApprenant[$aid] = ['tier' => $tier, 'ordre' => $ordre, 'ts' => $ts, 'rt_id' => (int) $row->rt_id];
            }
        }

        $result = [];
        foreach ($bestByApprenant as $aid => $picked) {
            $result[$aid] = $picked['rt_id'];
        }

        return $result;
    }
}
