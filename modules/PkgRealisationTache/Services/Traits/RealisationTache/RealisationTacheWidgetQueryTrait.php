<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Carbon\Carbon;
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
     */
    public function getTachesAEvaluer(?int $formateurId = null, array $scopeFilters = []): array
    {
        $query = RealisationTache::query()
            ->with([
                'tache',
                'etatRealisationTache.workflowTache',
                'realisationProjet.apprenant',
                'realisationProjet.affectationProjet.projet',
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

        $items = [];
        $toApproveCount = 0;
        $enEvaluationCount = 0;
        $over48hCount = 0;
        $now = Carbon::now();

        foreach ($query->get() as $rt) {
            $code = optional($rt->etatRealisationTache?->workflowTache)->code;
            if ($code === 'TO_APPROVE') {
                $toApproveCount++;
            } elseif ($code === 'EN_EVALUATION') {
                $enEvaluationCount++;
            } else {
                continue;
            }

            $depuis = $rt->updated_at ? Carbon::parse($rt->updated_at) : $now->copy();
            $waitHours = max(0, (int) $depuis->diffInHours($now));
            $isOver48h = $waitHours >= 48;
            if ($isOver48h) {
                $over48hCount++;
            }

            $apprenant = $rt->realisationProjet?->apprenant;
            $items[] = [
                'id' => $rt->id,
                'apprenant_nom' => $this->formatApprenantNom($apprenant),
                'tache_titre' => $rt->tache?->titre ?? 'Tâche',
                'projet_titre' => $rt->realisationProjet?->affectationProjet?->projet?->titre ?? '-',
                'statut_code' => $code,
                'statut_nom' => $rt->etatRealisationTache?->nom ?? $code,
                'wait_hours' => $waitHours,
                'is_over_48h' => $isOver48h,
            ];
        }

        usort($items, fn (array $a, array $b) => $b['wait_hours'] <=> $a['wait_hours']);

        return [
            'total' => count($items),
            'to_approve_count' => $toApproveCount,
            'en_evaluation_count' => $enEvaluationCount,
            'over_48h_count' => $over48hCount,
            'items' => $items,
        ];
    }

    /**
     * W-06 : Unifie les tâches EN_REMEDIATION (auto post-Live Coding + demande volontaire) et l'inactivité séance.
     */
    public function getRemediationEtBlocages(?int $formateurId = null, array $scopeFilters = []): array
    {
        $this->synchroniserRemediationPostLiveCoding($formateurId);

        $remediationQuery = RealisationTache::query()
            ->with([
                'tache',
                'etatRealisationTache.workflowTache',
                'realisationProjet.apprenant',
                'realisationProjet.affectationProjet.projet',
                'historiqueRealisationTaches' => fn ($q) => $q->latest('dateModification')->latest('id'),
            ])
            ->whereHas('etatRealisationTache.workflowTache', fn ($q) => $q->where('code', 'EN_REMEDIATION'))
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
        $seenApprenantIds = [];
        $autoCount = 0;
        $demandeCount = 0;
        $remediationCount = 0;

        foreach ($remediationQuery->get() as $rt) {
            $apprenant = $rt->realisationProjet?->apprenant;
            $apprenantId = $apprenant?->id;
            if ($apprenantId && in_array($apprenantId, $seenApprenantIds, true)) {
                continue;
            }
            if ($apprenantId) {
                $seenApprenantIds[] = $apprenantId;
            }
            $remediationCount++;

            $latestHistory = $rt->historiqueRealisationTaches->first()?->changement ?? '';
            if (Str::contains($latestHistory, self::HISTORIQUE_TAG_AUTO_POST_LC)) {
                $source = 'Auto post-Validation Live Coding';
                $autoCount++;
            } elseif (Str::contains($latestHistory, self::HISTORIQUE_TAG_DEMANDE_APPRENANT)) {
                $source = 'Demande Apprenant';
                $demandeCount++;
            } else {
                $source = 'Remédiation Formateur';
            }

            $items[] = [
                'realisation_tache_id' => $rt->id,
                'apprenant_id' => $apprenantId,
                'apprenant_nom' => $this->formatApprenantNom($apprenant),
                'tache_titre' => $rt->tache?->titre ?? 'Tâche',
                'projet_titre' => $rt->realisationProjet?->affectationProjet?->projet?->titre ?? '-',
                'source' => $source,
                'gravite' => $source === 'Auto post-Validation Live Coding' ? 'haute' : 'moyenne',
                'duree_label' => null,
            ];
        }

        $inactivite = app(InactivitePedagogiqueService::class)->getInactiviteData('seance');
        $inactifsCount = 0;
        $cutoffInactivite = Carbon::now()->subMinutes(30);

        foreach (($inactivite['metadata'] ?? []) as $tacheId => $meta) {
            $aid = $meta['apprenant_id'] ?? null;
            if ((int) ($meta['duree_minutes'] ?? 0) < 30 || ($aid && in_array($aid, $seenApprenantIds, true))) {
                continue;
            }

            $rt = RealisationTache::with(['tache', 'realisationProjet.apprenant', 'realisationProjet.affectationProjet.projet'])->find($tacheId);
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

            $inactifsCount++;
            $items[] = [
                'realisation_tache_id' => $rt->id,
                'apprenant_id' => $aid,
                'apprenant_nom' => $this->formatApprenantNom($rt->realisationProjet?->apprenant),
                'tache_titre' => $rt->tache?->titre ?? 'Tâche',
                'projet_titre' => $rt->realisationProjet?->affectationProjet?->projet?->titre ?? '-',
                'source' => 'Inactif (> seuil séance)',
                'gravite' => $meta['gravite'] ?? 'moyenne',
                'duree_label' => $meta['duree_formatee'] ?? null,
            ];
        }

        return [
            'total' => count($items),
            'en_remediation_count' => $remediationCount,
            'auto_post_lc_count' => $autoCount,
            'demande_apprenant_count' => $demandeCount,
            'inactifs_count' => $inactifsCount,
            'items' => $items,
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
