<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\RealisationTache;

/**
 * Trait dédié aux requêtes de lecture des widgets W-04 et W-06.
 */
trait RealisationTacheWidgetQueryTrait
{
    /**
     * W-04 : Retourne la file d'évaluation réelle (TO_APPROVE + EN_EVALUATION), en excluant strictement VALIDE_INTERMEDIAIRE.
     * Classe les items en Priorité 1 (LiveCoding fait / post-LC) puis Priorité 2 (pré-LC),
     * avec le compteur de pairs éligibles à VALIDE_INTERMEDIAIRE sur même Tache et même Groupe.
     */
    public function getTachesAEvaluer(?int $formateurId = null, array $scopeFilters = []): array
    {
        $query = RealisationTache::query()
            ->with([
                'tache.livrables',
                'tache.chapitre',
                'liveCodings',
                'etatRealisationTache.workflowTache',
                'realisationProjet.apprenant',
                'realisationProjet.livrablesRealisations.livrable',
                'realisationProjet.affectationProjet.projet',
                'realisationProjet.affectationProjet.groupe',
            ])
            ->whereHas('etatRealisationTache.workflowTache', function ($q) {
                $q->whereIn('code', WorkflowTacheEnum::validationQueueValues());
            });

        if ($formateurId !== null) {
            $query->whereHas('realisationProjet.affectationProjet.projet', function ($q) use ($formateurId) {
                $q->where('formateur_id', $formateurId);
            });
        }
        if (!empty($scopeFilters['groupe_ids'])) {
            $query->whereHas('realisationProjet.affectationProjet', fn ($q) => $q->whereIn('groupe_id', $scopeFilters['groupe_ids']));
        }
        if (!empty($scopeFilters['projet_ids'])) {
            $query->whereHas('realisationProjet.affectationProjet', fn ($q) => $q->whereIn('projet_id', $scopeFilters['projet_ids']));
        }

        $records = $query->get();
        $groupCounts = [];
        foreach ($records as $rec) {
            $gid = $rec->realisationProjet?->affectationProjet?->groupe_id;
            if ($rec->tache_id && $gid) {
                $key = $rec->tache_id . ':' . $gid;
                $groupCounts[$key] = ($groupCounts[$key] ?? 0) + 1;
            }
        }

        $items = [];
        $toApproveCount = 0;
        $enEvaluationCount = 0;
        $over48hCount = 0;
        $p1Count = 0;
        $p2Count = 0;
        $now = Carbon::now();
        $sessionCalc = app(\Modules\PkgAbsences\Services\SessionTimeCalculatorService::class);
        $recordGroupeIds = $records->map(static fn ($rec): int => (int) ($rec->realisationProjet?->affectationProjet?->groupe_id ?? 0))
            ->filter(static fn (int $gid): bool => $gid > 0)
            ->unique()
            ->values()
            ->all();
        if (!empty($recordGroupeIds)) {
            $sessionCalc->preloadSchedulesForGroupes($recordGroupeIds, $now->copy()->subDays(14), $now);
        }

        foreach ($records as $rt) {
            $code = optional($rt->etatRealisationTache?->workflowTache)->code;
            if ($code === WorkflowTacheEnum::TO_APPROVE->value) {
                $toApproveCount++;
            } elseif ($code === WorkflowTacheEnum::EN_EVALUATION->value) {
                $enEvaluationCount++;
            } else {
                continue;
            }

            $affectation = $rt->realisationProjet?->affectationProjet;
            $groupeId = $affectation?->groupe_id;
            $depuis = $rt->updated_at ? Carbon::parse($rt->updated_at) : $now->copy();
            $waitMinutes = max(0, $sessionCalc->diffSessionMinutes(
                $depuis,
                $now,
                $groupeId ? (int) $groupeId : null,
                $formateurId
            ));
            $waitHours = intdiv($waitMinutes, 60);
            $isOver48h = $waitHours >= 48;
            if ($isOver48h) {
                $over48hCount++;
            }

            $hasLiveCoding = (bool) $rt->is_live_coding || $rt->liveCodings->isNotEmpty();
            $isPostLiveCodingCollectif = $affectation?->date_fin_live_coding_collectif !== null;
            $priorite = (($code === WorkflowTacheEnum::TO_APPROVE->value && $hasLiveCoding) || $isPostLiveCodingCollectif) ? 1 : 2;
            if ($priorite === 1) {
                $p1Count++;
            } else {
                $p2Count++;
            }

            $groupKey = ($rt->tache_id && $groupeId) ? ($rt->tache_id . ':' . $groupeId) : null;
            $pairsEligiblesCount = $groupKey ? max(0, ($groupCounts[$groupKey] ?? 1) - 1) : 0;

            $tacheLivrableIds = $rt->tache?->livrables?->pluck('id')->all() ?? [];
            $livrables = ($rt->realisationProjet?->livrablesRealisations ?? collect())
                ->filter(fn ($lr) => empty($tacheLivrableIds) || in_array($lr->livrable_id, $tacheLivrableIds, true))
                ->map(fn ($lr) => [
                    'titre' => $lr->titre ?: ($lr->livrable?->titre ?? 'Livrable'),
                    'lien' => $lr->lien,
                ])
                ->values()
                ->all();

            $apprenant = $rt->realisationProjet?->apprenant;
            $items[] = [
                'id' => $rt->id,
                'tache_id' => $rt->tache_id,
                'tache_affectation_id' => $rt->tache_affectation_id,
                'affectation_projet_id' => $affectation?->id,
                'projet_id' => $affectation?->projet_id,
                'apprenant_id' => $apprenant?->id,
                'groupe_id' => $groupeId,
                'groupe_code' => $affectation?->groupe?->code ?? '-',
                'apprenant_nom' => $this->formatApprenantNom($apprenant),
                'tache_ordre' => $rt->tache?->ordre !== null ? (int) $rt->tache->ordre : null,
                'tache_titre' => \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle($rt->tache?->titre ?? 'Tâche') ?: 'Tâche',
                'tuto_url' => $rt->tache?->chapitre?->lien ?: null,
                'projet_titre' => $affectation?->projet?->titre ?? '-',
                'statut_code' => $code,
                'statut_nom' => $rt->etatRealisationTache?->nom ?? $code,
                'priorite' => $priorite,
                'has_live_coding' => $hasLiveCoding,
                'is_post_lc_collectif' => $isPostLiveCodingCollectif,
                'pairs_eligibles_count' => $pairsEligiblesCount,
                'livrables' => $livrables,
                'wait_hours' => $waitHours,
                'wait_minutes' => $waitMinutes,
                'wait_ts' => $depuis->timestamp,
                'is_over_48h' => $isOver48h,
            ];
        }

        usort($items, static function (array $a, array $b): int {
            if ($a['priorite'] !== $b['priorite']) {
                return $a['priorite'] <=> $b['priorite'];
            }
            if ($a['pairs_eligibles_count'] !== $b['pairs_eligibles_count']) {
                return $b['pairs_eligibles_count'] <=> $a['pairs_eligibles_count'];
            }
            if ($a['wait_ts'] !== $b['wait_ts']) {
                return $a['wait_ts'] <=> $b['wait_ts'];
            }

            return $a['id'] <=> $b['id'];
        });

        return [
            'total' => count($items),
            'to_approve_count' => $toApproveCount,
            'en_evaluation_count' => $enEvaluationCount,
            'over_48h_count' => $over48hCount,
            'p1_count' => $p1Count,
            'p2_count' => $p2Count,
            'items' => $items,
        ];
    }

    /**
     * W-06 : Unifie exclusivement les suivis ouverts (`suivi_accompagnements.est_traite = false` / `BESOIN_AIDE`).
     */
    public function getRemediationEtBlocages(?int $formateurId = null, array $scopeFilters = []): array
    {
        $suiviTable = $this->getSuiviAccompagnementTable();
        $openSuiviRtIds = [];
        $anySuiviRtIds = [];
        $diagnosticsByRtId = [];
        if ($suiviTable) {
            $flagCol = Schema::hasColumn($suiviTable, 'est_traite') ? 'est_traite' : 'est_resolu';
            $hasDiagnostic = Schema::hasColumn($suiviTable, 'diagnostic');
            $suiviRows = DB::table($suiviTable)
                ->select('realisation_tache_id', DB::raw("MIN({$flagCol}) as min_flag"))
                ->groupBy('realisation_tache_id')
                ->get();

            foreach ($suiviRows as $row) {
                $rtId = (int) $row->realisation_tache_id;
                $anySuiviRtIds[] = $rtId;
                if ((int) $row->min_flag === 0) {
                    $openSuiviRtIds[] = $rtId;
                }
            }

            if ($hasDiagnostic && !empty($anySuiviRtIds)) {
                $diagnosticsByRtId = DB::table($suiviTable)
                    ->whereIn('realisation_tache_id', $anySuiviRtIds)
                    ->whereNotNull('diagnostic')
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id')
                    ->get(['realisation_tache_id', 'diagnostic'])
                    ->groupBy('realisation_tache_id')
                    ->map(fn ($rows) => trim((string) ($rows->first()?->diagnostic ?? '')))
                    ->filter()
                    ->all();
            }
        }

        $remediationQuery = RealisationTache::query()
            ->with([
                'tache',
                'etatRealisationTache.workflowTache',
                'realisationProjet.apprenant',
                'realisationProjet.affectationProjet.projet',
                'historiqueRealisationTaches' => fn ($q) => $q->latest('dateModification')->latest('id'),
            ])
            ->where(function ($q) use ($openSuiviRtIds, $anySuiviRtIds) {
                if (!empty($openSuiviRtIds)) {
                    $q->whereIn('id', $openSuiviRtIds)
                        ->orWhere(function ($sub) use ($anySuiviRtIds) {
                            $sub->whereHas('etatRealisationTache.workflowTache', fn ($wf) => $wf->where('code', WorkflowTacheEnum::BESOIN_AIDE->value))
                                ->when(!empty($anySuiviRtIds), fn ($q2) => $q2->whereNotIn('id', $anySuiviRtIds));
                        });
                } else {
                    $q->whereHas('etatRealisationTache.workflowTache', fn ($wf) => $wf->where('code', WorkflowTacheEnum::BESOIN_AIDE->value))
                        ->when(!empty($anySuiviRtIds), fn ($q2) => $q2->whereNotIn('id', $anySuiviRtIds));
                }
            })
            ->where(function ($q) {
                $q->whereNull('etat_realisation_tache_id')
                    ->orWhereHas('etatRealisationTache.workflowTache', fn ($wf) => $wf->whereNotIn('code', WorkflowTacheEnum::validatedValues()));
            })
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if ($formateurId !== null) {
            $remediationQuery->whereHas('realisationProjet.affectationProjet.projet', fn ($q) => $q->where('formateur_id', $formateurId));
        }
        if (!empty($scopeFilters['groupe_ids'])) {
            $remediationQuery->whereHas('realisationProjet.affectationProjet', fn ($q) => $q->whereIn('groupe_id', $scopeFilters['groupe_ids']));
        }
        if (!empty($scopeFilters['projet_ids'])) {
            $remediationQuery->whereHas('realisationProjet.affectationProjet', fn ($q) => $q->whereIn('projet_id', $scopeFilters['projet_ids']));
        }

        $items = [];
        $seenRtIds = [];
        $autoCount = 0;
        $demandeCount = 0;
        $remediationCount = 0;

        foreach ($remediationQuery->get() as $rt) {
            if (in_array((int) $rt->id, $seenRtIds, true)) {
                continue;
            }
            $seenRtIds[] = (int) $rt->id;
            $apprenant = $rt->realisationProjet?->apprenant;
            $apprenantId = $apprenant?->id;
            $remediationCount++;

            $historiesText = $rt->historiqueRealisationTaches
                ->pluck('changement')
                ->implode(' ');

            if (Str::contains($historiesText, self::HISTORIQUE_TAG_AUTO_POST_LC)) {
                $source = 'Auto post-Validation Live Coding';
                $defaultCause = __('Dépassement du délai après validation du Live Coding collectif.');
                $autoCount++;
            } elseif (Str::contains($historiesText, self::HISTORIQUE_TAG_DEMANDE_APPRENANT)) {
                $source = 'Demande Apprenant';
                $defaultCause = __('Demande d’aide volontaire de l’apprenant.');
                $demandeCount++;
            } else {
                $source = 'Accompagnement Formateur';
                $defaultCause = __('Suivi déclenché suite à un blocage ou passage à Besoin d’aide.');
            }

            $storedCause = $diagnosticsByRtId[(int) $rt->id] ?? '';
            $cause = ($storedCause !== '' && $storedCause !== "Accompagnement requis (Besoin d'aide)")
                ? $storedCause
                : $defaultCause;

            $etatCode = optional($rt->etatRealisationTache?->workflowTache)->code;
            $items[] = [
                'realisation_tache_id' => $rt->id,
                'tache_id' => $rt->tache_id,
                'affectation_projet_id' => $rt->realisationProjet?->affectation_projet_id,
                'apprenant_id' => $apprenantId,
                'apprenant_nom' => $this->formatApprenantNom($apprenant),
                'tache_ordre' => $rt->tache?->ordre !== null ? (int) $rt->tache->ordre : null,
                'tache_titre' => \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle($rt->tache?->titre ?? 'Tâche') ?: 'Tâche',
                'projet_titre' => $rt->realisationProjet?->affectationProjet?->projet?->titre ?? '-',
                'etat_code' => $etatCode,
                'etat_nom' => $rt->etatRealisationTache?->nom ?? $etatCode,
                'source' => $source,
                'cause' => $cause,
                'gravite' => $source === 'Auto post-Validation Live Coding' ? 'haute' : 'moyenne',
                'duree_label' => null,
            ];
        }

        $treated = $this->getSuivisAccompagnementsTraites($formateurId, $scopeFilters, 20);

        return [
            'total' => count($items),
            'en_remediation_count' => $remediationCount,
            'auto_post_lc_count' => $autoCount,
            'demande_apprenant_count' => $demandeCount,
            'inactifs_count' => 0,
            'items' => $items,
            'treated_count' => $treated['total_count'],
            'treated_items' => $treated['items'],
        ];
    }

    private function formatApprenantNom($apprenant): string
    {
        if (!$apprenant) {
            return 'Apprenant';
        }

        return trim(($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? '')) ?: (string) $apprenant;
    }
}
