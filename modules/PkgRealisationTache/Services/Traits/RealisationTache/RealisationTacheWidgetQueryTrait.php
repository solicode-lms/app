<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\InactivitePedagogiqueService;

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
                $q->whereIn('code', ['TO_APPROVE', 'EN_EVALUATION']);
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

        foreach ($records as $rt) {
            $code = optional($rt->etatRealisationTache?->workflowTache)->code;
            if ($code === 'TO_APPROVE') {
                $toApproveCount++;
            } elseif ($code === 'EN_EVALUATION') {
                $enEvaluationCount++;
            } else {
                continue;
            }

            $depuis = $rt->updated_at ? Carbon::parse($rt->updated_at) : $now->copy();
            $waitMinutes = max(0, (int) $depuis->diffInMinutes($now));
            $waitHours = intdiv($waitMinutes, 60);
            $isOver48h = $waitHours >= 48;
            if ($isOver48h) {
                $over48hCount++;
            }

            $affectation = $rt->realisationProjet?->affectationProjet;
            $hasLiveCoding = (bool) $rt->is_live_coding || $rt->liveCodings->isNotEmpty();
            $isPostLiveCodingCollectif = $affectation?->date_fin_live_coding_collectif !== null;
            $priorite = (($code === 'TO_APPROVE' && $hasLiveCoding) || $isPostLiveCodingCollectif) ? 1 : 2;
            if ($priorite === 1) {
                $p1Count++;
            } else {
                $p2Count++;
            }

            $groupeId = $affectation?->groupe_id;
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
                'tache_titre' => $rt->tache?->titre ?? 'Tâche',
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
     * W-06 : Unifie les suivis ouverts (`suivi_accompagnements.est_traite = false` / `BESOIN_AIDE`) et l'inactivité séance.
     */
    public function getRemediationEtBlocages(?int $formateurId = null, array $scopeFilters = []): array
    {
        $this->synchroniserRemediationPostLiveCoding($formateurId);

        $suiviTable = $this->getSuiviAccompagnementTable();
        $openSuiviRtIds = [];
        $anySuiviRtIds = [];
        if ($suiviTable) {
            $flagCol = Schema::hasColumn($suiviTable, 'est_traite') ? 'est_traite' : 'est_resolu';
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
                            $sub->whereHas('etatRealisationTache.workflowTache', fn ($wf) => $wf->whereIn('code', ['BESOIN_AIDE', 'EN_REMEDIATION']))
                                ->when(!empty($anySuiviRtIds), fn ($q2) => $q2->whereNotIn('id', $anySuiviRtIds));
                        });
                } else {
                    $q->whereHas('etatRealisationTache.workflowTache', fn ($wf) => $wf->whereIn('code', ['BESOIN_AIDE', 'EN_REMEDIATION']))
                        ->when(!empty($anySuiviRtIds), fn ($q2) => $q2->whereNotIn('id', $anySuiviRtIds));
                }
            })
            ->where(function ($q) {
                $q->whereNull('etat_realisation_tache_id')
                    ->orWhereHas('etatRealisationTache.workflowTache', fn ($wf) => $wf->whereNotIn('code', ['APPROVED', 'VALIDE_INTERMEDIAIRE']));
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
                ->take(3)
                ->pluck('changement')
                ->implode(' ');

            if (Str::contains($historiesText, self::HISTORIQUE_TAG_AUTO_POST_LC)) {
                $source = 'Auto post-Validation Live Coding';
                $autoCount++;
            } elseif (Str::contains($historiesText, self::HISTORIQUE_TAG_DEMANDE_APPRENANT)) {
                $source = 'Demande Apprenant';
                $demandeCount++;
            } else {
                $source = 'Accompagnement Formateur';
            }

            $etatCode = optional($rt->etatRealisationTache?->workflowTache)->code;
            $items[] = [
                'realisation_tache_id' => $rt->id,
                'tache_id' => $rt->tache_id,
                'affectation_projet_id' => $rt->realisationProjet?->affectation_projet_id,
                'apprenant_id' => $apprenantId,
                'apprenant_nom' => $this->formatApprenantNom($apprenant),
                'tache_ordre' => $rt->tache?->ordre !== null ? (int) $rt->tache->ordre : null,
                'tache_titre' => $rt->tache?->titre ?? 'Tâche',
                'projet_titre' => $rt->realisationProjet?->affectationProjet?->projet?->titre ?? '-',
                'etat_code' => $etatCode,
                'etat_nom' => $rt->etatRealisationTache?->nom ?? $etatCode,
                'source' => $source,
                'gravite' => $source === 'Auto post-Validation Live Coding' ? 'haute' : 'moyenne',
                'duree_label' => null,
            ];
        }

        $inactiviteFilters = array_filter([
            'formateur_id' => $formateurId,
            'groupe_ids' => $scopeFilters['groupe_ids'] ?? null,
            'projet_ids' => $scopeFilters['projet_ids'] ?? null,
        ], static fn ($v) => $v !== null && $v !== []);

        $inactivite = app(InactivitePedagogiqueService::class)->getInactiviteData('seance', $inactiviteFilters);
        $inactifsCount = 0;
        $cutoffInactivite = Carbon::now()->subMinutes(30);

        $candidateMetaByRtId = [];
        foreach (($inactivite['metadata'] ?? []) as $tacheId => $meta) {
            if ((int) ($meta['duree_minutes'] ?? 0) < 30 || in_array((int) $tacheId, $seenRtIds, true)) {
                continue;
            }
            $candidateMetaByRtId[(int) $tacheId] = $meta;
        }

        $rtsById = !empty($candidateMetaByRtId)
            ? RealisationTache::withoutGlobalScopes()
                ->with(['tache', 'etatRealisationTache.workflowTache', 'realisationProjet.apprenant', 'realisationProjet.affectationProjet.projet'])
                ->whereIn('id', array_keys($candidateMetaByRtId))
                ->get()
                ->keyBy('id')
            : collect();

        foreach ($candidateMetaByRtId as $tacheId => $meta) {
            $aid = $meta['apprenant_id'] ?? null;
            $rt = $rtsById->get($tacheId);
            if (!$rt || ($rt->updated_at && Carbon::parse($rt->updated_at)->gt($cutoffInactivite))) {
                continue;
            }
            if ($formateurId !== null && (int) $rt->realisationProjet?->affectationProjet?->projet?->formateur_id !== $formateurId) {
                continue;
            }
            if (!empty($scopeFilters['groupe_ids']) && !in_array((int) $rt->realisationProjet?->affectationProjet?->groupe_id, $scopeFilters['groupe_ids'], true)) {
                continue;
            }
            if (!empty($scopeFilters['projet_ids']) && !in_array((int) $rt->realisationProjet?->affectationProjet?->projet_id, $scopeFilters['projet_ids'], true)) {
                continue;
            }

            $seenRtIds[] = (int) $rt->id;
            $inactifsCount++;
            $inactifEtatCode = optional($rt->etatRealisationTache?->workflowTache)->code;
            $items[] = [
                'realisation_tache_id' => $rt->id,
                'tache_id' => $rt->tache_id,
                'affectation_projet_id' => $rt->realisationProjet?->affectation_projet_id,
                'apprenant_id' => $aid,
                'apprenant_nom' => $this->formatApprenantNom($rt->realisationProjet?->apprenant),
                'tache_titre' => $rt->tache?->titre ?? 'Tâche',
                'projet_titre' => $rt->realisationProjet?->affectationProjet?->projet?->titre ?? '-',
                'etat_code' => $inactifEtatCode,
                'etat_nom' => $rt->etatRealisationTache?->nom ?? $inactifEtatCode,
                'source' => 'Inactif (> seuil séance)',
                'gravite' => $meta['gravite'] ?? 'moyenne',
                'duree_label' => $meta['duree_formatee'] ?? null,
            ];
        }

        $treated = $this->getSuivisAccompagnementsTraites($formateurId, $scopeFilters, 20);

        return [
            'total' => count($items),
            'en_remediation_count' => $remediationCount,
            'auto_post_lc_count' => $autoCount,
            'demande_apprenant_count' => $demandeCount,
            'inactifs_count' => $inactifsCount,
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
