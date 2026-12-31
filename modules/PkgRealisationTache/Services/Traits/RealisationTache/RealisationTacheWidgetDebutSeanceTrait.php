<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAbsences\Services\SessionTimeCalculatorService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Services\SeanceService;

/**
 * Trait dédié au widget W-03 : Activité du groupe en séance
 * (alertes grands problèmes / >= 30 min, répartition par parcours N1/N2/N3, transition et absents).
 */
trait RealisationTacheWidgetDebutSeanceTrait
{
    use RealisationTacheWidgetDebutSeanceGroupTrait;

    public const SEUIL_SANS_TACHE_MINUTES = 30;
    public const SEUIL_GRAND_PROBLEME_SANS_TACHE_MINUTES = 60;

    /**
     * W-03 : Analyse l'activité en séance des apprenants sur projets actifs,
     * calcule `% conformes`, les compteurs par parcours (N1/N2/N3/AUTRE) et les groupes d'action.
     */
    public function getDebutSeanceTachesActives(?int $formateurId = null, array $scopeFilters = []): array
    {
        $affectationsQuery = AffectationProjet::query()
            ->whereHas('realisationProjets', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('etats_realisation_projet_id')
                        ->orWhereHas('etatsRealisationProjet', fn ($eq) => $eq->where('code', '!=', 'DONE'));
                });
            });

        if (empty($scopeFilters['projet_ids'])) {
            $affectationsQuery->where(function ($q) {
                $q->whereNull('date_fin')
                    ->orWhereDate('date_fin', '>=', Carbon::today()->toDateString())
                    ->orWhereHas('realisationProjets.realisationTaches.etatRealisationTache.workflowTache', function ($wq) {
                        $wq->whereIn('code', [
                            WorkflowTacheEnum::IN_PROGRESS->value,
                            WorkflowTacheEnum::IN_LIVE_CODING->value,
                            WorkflowTacheEnum::READY_FOR_LIVE_CODING->value,
                            WorkflowTacheEnum::TO_APPROVE->value,
                            WorkflowTacheEnum::EN_EVALUATION->value,
                        ]);
                    });
            });
        }

        if ($formateurId !== null) {
            $affectationsQuery->whereHas('projet', fn ($q) => $q->where('formateur_id', $formateurId));
        }
        if (!empty($scopeFilters['groupe_ids'])) {
            $affectationsQuery->whereIn('groupe_id', $scopeFilters['groupe_ids']);
        }
        if (!empty($scopeFilters['projet_ids'])) {
            $affectationsQuery->whereIn('projet_id', $scopeFilters['projet_ids']);
        }

        $affectationIds = $affectationsQuery->pluck('id');
        if ($affectationIds->isEmpty()) {
            return $this->emptyDebutSeanceResult();
        }

        $rpRows = DB::table('realisation_projets as rp')
            ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
            ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
            ->leftJoin('projets as p', 'p.id', '=', 'ap.projet_id')
            ->leftJoin('groupes as g', 'g.id', '=', 'ap.groupe_id')
            ->whereIn('rp.affectation_projet_id', $affectationIds)
            ->where('a.actif', true)
            ->select([
                'rp.id as rp_id',
                'rp.affectation_projet_id',
                'rp.created_at as rp_created_at',
                'ap.projet_id',
                'p.titre as projet_titre',
                'ap.groupe_id',
                'g.code as groupe_code',
                'g.nom as groupe_nom',
                'a.id as apprenant_id',
                'a.nom as apprenant_nom',
                'a.prenom as apprenant_prenom',
            ])
            ->get();

        $rpIds = $rpRows->pluck('rp_id')->map(static fn ($id): int => (int) $id)->all();
        $rtRowsByRpId = [];
        if (!empty($rpIds)) {
            $hasParallelAllowed = \Illuminate\Support\Facades\Schema::hasColumn('realisation_taches', 'is_parallel_allowed');
            $rtRows = DB::table('realisation_taches as rt')
                ->leftJoin('taches as t', 't.id', '=', 'rt.tache_id')
                ->leftJoin('chapitres as ch', 'ch.id', '=', 't.chapitre_id')
                ->leftJoin('phase_evaluations as pe', 'pe.id', '=', 't.phase_evaluation_id')
                ->leftJoin('phase_projets as pp', 'pp.id', '=', 't.phase_projet_id')
                ->leftJoin('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
                ->leftJoin('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
                ->whereIn('rt.realisation_projet_id', $rpIds)
                ->select([
                    'rt.id',
                    'rt.tache_id',
                    'rt.realisation_projet_id',
                    $hasParallelAllowed ? 'rt.is_parallel_allowed' : DB::raw('0 as is_parallel_allowed'),
                    'rt.updated_at',
                    't.ordre as tache_ordre',
                    't.titre as tache_titre',
                    't.chapitre_id',
                    't.is_live_coding_task',
                    'ch.lien as tuto_url',
                    'pe.code as pe_code',
                    'pp.code as pp_code',
                    'ert.nom as etat_nom',
                    'wt.code as etat_code',
                ])
                ->get();

            foreach ($rtRows as $rtRow) {
                $rtRowsByRpId[(int) $rtRow->realisation_projet_id][] = $rtRow;
            }
        }

        // Dernière modification strictement effectuée par l'apprenant lui-même (ignore les actions formateur/système)
        $lastApprenantHist = HistoriqueRealisationTache::query()
            ->join('realisation_taches', 'historique_realisation_taches.realisation_tache_id', '=', 'realisation_taches.id')
            ->join('realisation_projets', 'realisation_taches.realisation_projet_id', '=', 'realisation_projets.id')
            ->join('apprenants', 'realisation_projets.apprenant_id', '=', 'apprenants.id')
            ->whereIn('realisation_projets.affectation_projet_id', $affectationIds)
            ->whereColumn('historique_realisation_taches.user_id', '=', 'apprenants.user_id')
            ->whereNotNull('historique_realisation_taches.dateModification')
            ->groupBy('realisation_projets.apprenant_id')
            ->selectRaw('realisation_projets.apprenant_id as apprenant_id, MAX(historique_realisation_taches.dateModification) as last_date')
            ->pluck('last_date', 'apprenant_id');

        $parApprenant = [];
        foreach ($rpRows as $rp) {
            $aid = (int) $rp->apprenant_id;
            $groupeId = $rp->groupe_id;
            $groupeNom = $rp->groupe_code ?: ($rp->groupe_nom ?? null);
            $projetId = $rp->projet_id;
            $projetTitre = $rp->projet_titre ?? '-';

            $parApprenant[$aid] ??= [
                'apprenant_id' => $aid,
                'apprenant_nom' => trim(($rp->apprenant_nom ?? '') . ' ' . ($rp->apprenant_prenom ?? '')) ?: ('Apprenant #' . $aid),
                'groupe_id' => $groupeId,
                'groupe_nom' => $groupeNom,
                'projet_ids' => [],
                'affectation_projet_ids' => [],
                'projet_titre' => $projetTitre,
                'in_progress' => [],
                'dernier_statut_ts' => -1,
                'dernier_statut_id' => 0,
                'dernier_statut_code' => null,
                'dernier_statut_nom' => null,
                'fallback_tache_id' => null,
                'fallback_statut' => null,
                'rp_created_at' => $rp->rp_created_at,
            ];

            if (!$parApprenant[$aid]['groupe_id'] && $groupeId) {
                $parApprenant[$aid]['groupe_id'] = $groupeId;
            }
            if (!$parApprenant[$aid]['groupe_nom'] && $groupeNom) {
                $parApprenant[$aid]['groupe_nom'] = $groupeNom;
            }
            if ($projetId) {
                $parApprenant[$aid]['projet_ids'][(int) $projetId] = true;
            }
            if ($rp->affectation_projet_id) {
                $parApprenant[$aid]['affectation_projet_ids'][(int) $rp->affectation_projet_id] = true;
            }
            if ($rp->rp_created_at && (!$parApprenant[$aid]['rp_created_at'] || Carbon::parse($rp->rp_created_at)->lt(Carbon::parse($parApprenant[$aid]['rp_created_at'])))) {
                $parApprenant[$aid]['rp_created_at'] = $rp->rp_created_at;
            }

            foreach ($rtRowsByRpId[(int) $rp->rp_id] ?? [] as $rt) {
                $code = $rt->etat_code;
                $statutNom = $rt->etat_nom ?? $code;
                $rtTs = $rt->updated_at ? Carbon::parse($rt->updated_at)->timestamp : 0;

                if ($rtTs > $parApprenant[$aid]['dernier_statut_ts'] || ($rtTs === $parApprenant[$aid]['dernier_statut_ts'] && (int) $rt->id > $parApprenant[$aid]['dernier_statut_id'])) {
                    $parApprenant[$aid]['dernier_statut_ts'] = $rtTs;
                    $parApprenant[$aid]['dernier_statut_id'] = (int) $rt->id;
                    $parApprenant[$aid]['dernier_statut_code'] = $code;
                    $parApprenant[$aid]['dernier_statut_nom'] = $statutNom;
                }

                if (in_array($code, [
                    WorkflowTacheEnum::IN_PROGRESS->value,
                    WorkflowTacheEnum::IN_LIVE_CODING->value,
                    WorkflowTacheEnum::READY_FOR_LIVE_CODING->value,
                ], true)) {
                    $parcours = $this->resolveParcoursNiveau((object) [
                        'chapitre_id' => $rt->chapitre_id,
                        'is_live_coding_task' => $rt->is_live_coding_task,
                        'phaseEvaluation' => (object) ['code' => $rt->pe_code],
                        'phaseProjet' => (object) ['code' => $rt->pp_code],
                    ]);
                    $parApprenant[$aid]['in_progress'][] = [
                        'id' => (int) $rt->id,
                        'tache_id' => (int) $rt->tache_id,
                        'tache_ordre' => $rt->tache_ordre !== null ? (int) $rt->tache_ordre : null,
                        'titre' => \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle($rt->tache_titre ?? 'Tâche') ?: 'Tâche',
                        'tuto_url' => $rt->tuto_url ?: null,
                        'projet_id' => $projetId,
                        'affectation_projet_id' => $rp->affectation_projet_id,
                        'projet_titre' => $projetTitre,
                        'groupe_id' => $groupeId,
                        'etat_code' => $code,
                        'etat_nom' => $statutNom,
                        'is_parallel_allowed' => (bool) ($rt->is_parallel_allowed ?? false),
                        'parcours_code' => $parcours['parcours_code'],
                        'parcours_label' => $parcours['parcours_label'],
                        'phase_projet_code' => $parcours['phase_projet_code'],
                        'is_live_coding_prototype' => $parcours['is_live_coding_prototype'],
                    ];
                } else {
                    if (!$parApprenant[$aid]['fallback_tache_id'] || ($code === WorkflowTacheEnum::ABSENT->value && $parApprenant[$aid]['fallback_statut'] !== WorkflowTacheEnum::ABSENT->value)) {
                        $parApprenant[$aid]['fallback_tache_id'] = (int) $rt->id;
                        $parApprenant[$aid]['fallback_statut'] = $code;
                    }
                }
            }
        }

        $now = Carbon::now();
        $absentsAujourdhui = $this->resolveApprenantsAbsentsAujourdhui(array_keys($parApprenant));
        $items = [];
        $zeroCount = 0;
        $multiCount = 0;
        $okCount = 0;
        $absentsCount = 0;
        $over30MinCount = 0;

        foreach ($parApprenant as $entry) {
            usort($entry['in_progress'], static function (array $a, array $b): int {
                $rank = static fn (array $t): int => in_array($t['etat_code'] ?? '', WorkflowTacheEnum::liveCodingActiveValues(), true) ? 0 : 1;
                return $rank($a) <=> $rank($b);
            });

            $count = count($entry['in_progress']);
            $regularCount = count(array_filter(
                $entry['in_progress'],
                static fn (array $t): bool => ($t['etat_code'] ?? '') === WorkflowTacheEnum::IN_PROGRESS->value && empty($t['is_parallel_allowed'])
            ));
            $liveCodingCount = count(array_filter(
                $entry['in_progress'],
                static fn (array $t): bool => in_array($t['etat_code'] ?? '', WorkflowTacheEnum::liveCodingActiveValues(), true)
            ));
            $hasLiveCoding = $liveCodingCount > 0;
            $isZero = $count === 0;
            $isMulti = $regularCount > 1;
            $isAbsent = !empty($absentsAujourdhui[$entry['apprenant_id']]);

            if ($isZero) {
                $zeroCount++;
            } elseif ($isMulti) {
                $multiCount++;
            } else {
                $okCount++;
            }
            if ($isAbsent) {
                $absentsCount++;
            }

            $sansTacheMinutes = 0;
            $isOver30Min = false;
            $isOver60Min = false;
            $sansTacheLabel = null;
            $hasApprenantActivity = true;

            if ($isZero) {
                $histDate = $lastApprenantHist->get($entry['apprenant_id']);
                $hasApprenantActivity = !empty($histDate);
                $referenceAt = $hasApprenantActivity
                    ? Carbon::parse($histDate)
                    : ($entry['rp_created_at'] ? Carbon::parse($entry['rp_created_at']) : $now->copy());

                $sessionCalc = app(SessionTimeCalculatorService::class);
                $sansTacheMinutes = $referenceAt->lte($now)
                    ? $sessionCalc->diffSessionMinutes($referenceAt, $now, $entry['groupe_id'] ? (int) $entry['groupe_id'] : null, $formateurId)
                    : 0;
                $isOver30Min = !$isAbsent && $sansTacheMinutes >= self::SEUIL_SANS_TACHE_MINUTES;
                $isOver60Min = !$isAbsent && $sansTacheMinutes > self::SEUIL_GRAND_PROBLEME_SANS_TACHE_MINUTES;
                if ($isOver30Min) {
                    $over30MinCount++;
                }
                $sansTacheLabel = $this->formatDureeSansTache($sansTacheMinutes);
            }

            $uniqueProjetIds = array_keys($entry['projet_ids']);
            $uniqueAffectationIds = array_keys($entry['affectation_projet_ids']);
            $items[] = [
                'apprenant_id' => $entry['apprenant_id'],
                'apprenant_nom' => $entry['apprenant_nom'],
                'groupe_id' => $entry['groupe_id'],
                'groupe_nom' => $entry['groupe_nom'],
                'projet_id' => count($uniqueProjetIds) === 1 ? (int) $uniqueProjetIds[0] : null,
                'affectation_projet_id' => count($uniqueAffectationIds) === 1 ? (int) $uniqueAffectationIds[0] : null,
                'projet_titre' => $entry['projet_titre'],
                'in_progress_count' => $count,
                'regular_in_progress_count' => $regularCount,
                'live_coding_count' => $liveCodingCount,
                'has_live_coding' => $hasLiveCoding,
                'anomalie_type' => $isZero ? 'ZERO' : ($isMulti ? 'MULTIPLE' : 'OK'),
                'est_absent_aujourdhui' => $isAbsent,
                'dernier_statut_code' => $entry['dernier_statut_code'],
                'dernier_statut_nom' => $entry['dernier_statut_nom'],
                'in_progress_taches' => $entry['in_progress'],
                'taches_titles' => array_map(fn ($t) => $t['titre'], $entry['in_progress']),
                'first_in_progress_id' => $entry['in_progress'][0]['id'] ?? null,
                'fallback_tache_id' => $entry['fallback_tache_id'],
                'fallback_statut' => $entry['fallback_statut'],
                'sans_tache_minutes' => $sansTacheMinutes,
                'sans_tache_label' => $sansTacheLabel,
                'is_over_30min' => $isOver30Min,
                'is_over_60min' => $isOver60Min,
                'has_apprenant_activity' => $hasApprenantActivity,
            ];
        }

        usort($items, static function (array $a, array $b): int {
            $priority = static function (array $item): int {
                if ($item['est_absent_aujourdhui']) {
                    return 5;
                }
                if ($item['anomalie_type'] === 'MULTIPLE' || $item['is_over_60min']) {
                    return 0;
                }
                if ($item['is_over_30min']) {
                    return 1;
                }
                if ($item['anomalie_type'] === 'OK') {
                    return 2;
                }
                return 3;
            };

            return [$priority($a), -$a['sans_tache_minutes'], -$a['in_progress_count'], mb_strtolower($a['apprenant_nom'])]
                <=> [$priority($b), -$b['sans_tache_minutes'], -$b['in_progress_count'], mb_strtolower($b['apprenant_nom'])];
        });

        $grouped = $this->buildActiviteSeanceGroups($items);

        return array_merge([
            'has_active_projects' => true,
            'total_apprenants' => count($parApprenant),
            'zero_count' => $zeroCount,
            'multi_count' => $multiCount,
            'ok_count' => $okCount,
            'absents_count' => $absentsCount,
            'over_30min_count' => $over30MinCount,
            'anomalies_count' => $grouped['grands_problemes_count'] + $grouped['sans_tache_30min_count'],
            'items' => $items,
        ], $grouped);
    }

    /**
     * Retourne les apprenants absents aujourd'hui selon la gestion d'absence (PkgAbsences),
     * en levant l'état absent si l'apprenant a validé sa présence sur une séance ultérieure du même jour.
     *
     * @param int[] $apprenantIds
     * @return array<int, bool>
     */
    private function resolveApprenantsAbsentsAujourdhui(array $apprenantIds): array
    {
        if (empty($apprenantIds)) {
            return [];
        }

        $slotOrder = array_flip(array_values(array_filter(array_column(app(SeanceService::class)->getSeances(), 'id'))));
        $presenceService = app(PresenceService::class);
        $today = Carbon::today()->toDateString();

        $presences = Presence::query()
            ->with(['seanceFormation.seancePlanning'])
            ->whereIn('apprenant_id', $apprenantIds)
            ->whereHas('seanceFormation', fn ($q) => $q->whereDate('date_seance', $today))
            ->get()
            ->sortBy(function (Presence $p) use ($slotOrder) {
                $code = $p->seanceFormation?->seancePlanning?->code_seance ?? '';
                return [$slotOrder[$code] ?? PHP_INT_MAX, (int) $p->seance_formation_id, (int) $p->id];
            });

        $absents = [];
        foreach ($presences as $presence) {
            $code = $presenceService->getStatut($presence)['code'];
            if ($code === PresenceService::STATUT_ABSENT) {
                $absents[$presence->apprenant_id] = true;
            } elseif (in_array($code, [PresenceService::STATUT_PRESENT, PresenceService::STATUT_A_VERIFIER], true)) {
                unset($absents[$presence->apprenant_id]);
            }
        }

        return $absents;
    }

    private function formatDureeSansTache(int $minutes): string
    {
        if ($minutes <= 0) {
            return '< 1min';
        }
        if ($minutes >= 1440) {
            $days = intdiv($minutes, 1440);
            $hours = intdiv($minutes % 1440, 60);

            return $hours > 0 ? "{$days}j {$hours}h" : "{$days}j";
        }
        if ($minutes >= 60) {
            $hours = intdiv($minutes, 60);
            $rem = $minutes % 60;

            return $rem > 0 ? "{$hours}h {$rem}min" : "{$hours}h";
        }

        return "{$minutes}min";
    }
}
