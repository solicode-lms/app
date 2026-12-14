<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Carbon\Carbon;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;

/**
 * Trait dédié au widget W-03 : contrôle début de séance des tâches actives (0 ou >1 IN_PROGRESS)
 * avec calcul de la durée sans tâche en cours basée strictement sur les modifications de l'apprenant.
 */
trait RealisationTacheWidgetDebutSeanceTrait
{
    public const SEUIL_SANS_TACHE_MINUTES = 10;

    /**
     * W-03 : Vérifie que chaque apprenant sur un projet actif a exactement 1 tâche IN_PROGRESS (signale 0 et > 1)
     * et calcule depuis combien de temps un apprenant à 0 tâche n'a pas eu de modification personnelle.
     */
    public function getDebutSeanceTachesActives(?int $formateurId = null, array $scopeFilters = []): array
    {
        $affectationsQuery = AffectationProjet::query()
            ->where(fn ($q) => $q->whereNull('date_fin')->orWhereDate('date_fin', '>=', Carbon::today()->toDateString()));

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
            return [
                'has_active_projects' => false,
                'total_apprenants' => 0,
                'zero_count' => 0,
                'multi_count' => 0,
                'over_10min_count' => 0,
                'anomalies_count' => 0,
                'items' => [],
            ];
        }

        $realisationProjets = RealisationProjet::query()
            ->with([
                'apprenant',
                'affectationProjet.projet',
                'affectationProjet.groupe',
                'realisationTaches.tache',
                'realisationTaches.etatRealisationTache.workflowTache',
            ])
            ->whereIn('affectation_projet_id', $affectationIds)
            ->get();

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
        foreach ($realisationProjets as $rp) {
            $apprenant = $rp->apprenant;
            if (!$apprenant) {
                continue;
            }
            $aid = $apprenant->id;
            $groupe = $rp->affectationProjet?->groupe;
            $groupeNom = $groupe?->code ?: ($groupe?->nom ?? null);

            $parApprenant[$aid] ??= [
                'apprenant_id' => $aid,
                'apprenant_nom' => $this->formatApprenantNom($apprenant),
                'groupe_nom' => $groupeNom,
                'projet_titre' => $rp->affectationProjet?->projet?->titre ?? '-',
                'in_progress' => [],
                'fallback_tache_id' => null,
                'fallback_statut' => null,
                'rp_created_at' => $rp->created_at,
            ];

            if (!$parApprenant[$aid]['groupe_nom'] && $groupeNom) {
                $parApprenant[$aid]['groupe_nom'] = $groupeNom;
            }
            if ($rp->created_at && (!$parApprenant[$aid]['rp_created_at'] || Carbon::parse($rp->created_at)->lt(Carbon::parse($parApprenant[$aid]['rp_created_at'])))) {
                $parApprenant[$aid]['rp_created_at'] = $rp->created_at;
            }

            foreach ($rp->realisationTaches as $rt) {
                $code = optional($rt->etatRealisationTache?->workflowTache)->code;
                if ($code === 'IN_PROGRESS') {
                    $parApprenant[$aid]['in_progress'][] = ['id' => $rt->id, 'titre' => $rt->tache?->titre ?? 'Tâche'];
                } elseif (!$parApprenant[$aid]['fallback_tache_id'] || ($code === 'ABSENT' && $parApprenant[$aid]['fallback_statut'] !== 'ABSENT')) {
                    $parApprenant[$aid]['fallback_tache_id'] = $rt->id;
                    $parApprenant[$aid]['fallback_statut'] = $code;
                }
            }
        }

        $now = Carbon::now();
        $items = [];
        $zeroCount = 0;
        $multiCount = 0;
        $over10MinCount = 0;

        foreach ($parApprenant as $entry) {
            $count = count($entry['in_progress']);
            if ($count === 1) {
                continue;
            }

            $isZero = $count === 0;
            $isZero ? $zeroCount++ : $multiCount++;

            $sansTacheMinutes = 0;
            $isOver10Min = false;
            $sansTacheLabel = null;
            $hasApprenantActivity = true;

            if ($isZero) {
                $histDate = $lastApprenantHist->get($entry['apprenant_id']);
                $hasApprenantActivity = !empty($histDate);
                $referenceAt = $hasApprenantActivity
                    ? Carbon::parse($histDate)
                    : ($entry['rp_created_at'] ? Carbon::parse($entry['rp_created_at']) : $now->copy());

                $sansTacheMinutes = $referenceAt->lte($now) ? (int) $referenceAt->diffInMinutes($now) : 0;
                $isOver10Min = $sansTacheMinutes > self::SEUIL_SANS_TACHE_MINUTES;
                if ($isOver10Min) {
                    $over10MinCount++;
                }
                $sansTacheLabel = $this->formatDureeSansTache($sansTacheMinutes);
            }

            $items[] = [
                'apprenant_id' => $entry['apprenant_id'],
                'apprenant_nom' => $entry['apprenant_nom'],
                'groupe_nom' => $entry['groupe_nom'],
                'projet_titre' => $entry['projet_titre'],
                'in_progress_count' => $count,
                'anomalie_type' => $isZero ? 'ZERO' : 'MULTIPLE',
                'taches_titles' => array_map(fn ($t) => $t['titre'], $entry['in_progress']),
                'first_in_progress_id' => $entry['in_progress'][0]['id'] ?? null,
                'fallback_tache_id' => $entry['fallback_tache_id'],
                'fallback_statut' => $entry['fallback_statut'],
                'sans_tache_minutes' => $sansTacheMinutes,
                'sans_tache_label' => $sansTacheLabel,
                'is_over_10min' => $isOver10Min,
                'has_apprenant_activity' => $hasApprenantActivity,
            ];
        }

        usort($items, static function (array $a, array $b): int {
            $prioA = $a['anomalie_type'] === 'ZERO' ? ($a['is_over_10min'] ? 0 : 2) : 1;
            $prioB = $b['anomalie_type'] === 'ZERO' ? ($b['is_over_10min'] ? 0 : 2) : 1;

            return [$prioA, -$a['sans_tache_minutes'], -$a['in_progress_count'], $a['apprenant_nom']]
                <=> [$prioB, -$b['sans_tache_minutes'], -$b['in_progress_count'], $b['apprenant_nom']];
        });

        return [
            'has_active_projects' => true,
            'total_apprenants' => count($parApprenant),
            'zero_count' => $zeroCount,
            'multi_count' => $multiCount,
            'over_10min_count' => $over10MinCount,
            'anomalies_count' => $zeroCount + $multiCount,
            'items' => $items,
        ];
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
