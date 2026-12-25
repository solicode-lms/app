<?php

namespace Modules\PkgRealisationTache\Services\Traits\TacheAffectation;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Trait dédié au repli d'encadrement actif (N2 Prototype / Live Coding, N3 Réalisation, ou post-LC)
 * lorsque aucune tâche pré-Live Coding N1 n'est sélectionnée sur l'affectation.
 */
trait TacheAffectationEncadrementWidgetTrait
{
    /**
     * Retourne les tâches en cours d'encadrement :
     * - Priorité 1 : tâches pré-Live Coding N1 (`getLiveCodingTutorielActif`).
     * - Priorité 2 : pour chaque affectation active non couverte, tâches ayant des apprenants actifs
     *   (`IN_LIVE_CODING`, `READY_FOR_LIVE_CODING`, `IN_PROGRESS`, `PAUSED`).
     *
     * @param array<string, mixed> $scopeFilters
     * @return array<string, mixed>
     */
    public function getEncadrementTachesActives(?int $formateurId = null, array $scopeFilters = []): array
    {
        $lcStats = $this->getLiveCodingTutorielActif($formateurId, null, $scopeFilters, false);
        $items = array_map(static function (array $item): array {
            $realisations = $item['realisations_tache'] ?? [];
            $item['mode'] = 'live_coding_n1';
            $item['parcours_code'] = 'N1';
            $item['in_live_coding_count'] = count(array_filter(
                $realisations,
                static fn (array $r): bool => in_array($r['etat_code'] ?? '', ['IN_LIVE_CODING', 'READY_FOR_LIVE_CODING'], true)
            ));
            $item['in_progress_count'] = count(array_filter(
                $realisations,
                static fn (array $r): bool => ($r['etat_code'] ?? '') === 'IN_PROGRESS'
            ));
            $item['paused_count'] = count(array_filter(
                $realisations,
                static fn (array $r): bool => ($r['etat_code'] ?? '') === 'PAUSED'
            ));

            return $item;
        }, $lcStats['items'] ?? []);

        $coveredAffIds = array_values(array_unique(array_filter(array_column($items, 'affectation_projet_id'))));

        $activeAffQuery = AffectationProjet::query()
            ->whereHas('realisationProjets', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('etats_realisation_projet_id')
                        ->orWhereHas('etatsRealisationProjet', fn ($eq) => $eq->where('code', '!=', 'DONE'));
                });
            });

        if ($formateurId !== null) {
            $activeAffQuery->whereHas('projet', fn ($q) => $q->where('formateur_id', $formateurId));
        }
        if (!empty($scopeFilters['groupe_ids'])) {
            $activeAffQuery->whereIn('groupe_id', $scopeFilters['groupe_ids']);
        }
        if (!empty($scopeFilters['projet_ids'])) {
            $activeAffQuery->whereIn('projet_id', $scopeFilters['projet_ids']);
        }
        if (!empty($coveredAffIds)) {
            $activeAffQuery->whereNotIn('id', $coveredAffIds);
        }

        $uncoveredAffIds = $activeAffQuery->pluck('id')->all();
        if (empty($uncoveredAffIds)) {
            return [
                'has_live_coding_tasks' => !empty($items),
                'active_count' => $lcStats['active_count'] ?? 0,
                'seuil_atteint_count' => $lcStats['seuil_atteint_count'] ?? 0,
                'items' => $items,
            ];
        }

        $activeCodes = ['IN_LIVE_CODING', 'READY_FOR_LIVE_CODING', 'IN_PROGRESS', 'PAUSED'];
        $candidateTas = $this->model->newQuery()
            ->with([
                'tache.chapitre',
                'tache.phaseEvaluation',
                'tache.phaseProjet',
                'affectationProjet.projet',
                'affectationProjet.groupe',
                'realisationTaches.etatRealisationTache.workflowTache',
                'realisationTaches.realisationProjet.apprenant',
                'realisationTaches.realisationProjet.realisationTaches.etatRealisationTache.workflowTache',
            ])
            ->whereIn('affectation_projet_id', $uncoveredAffIds)
            ->whereHas('realisationTaches.etatRealisationTache.workflowTache', fn ($q) => $q->whereIn('code', $activeCodes))
            ->get();

        if ($candidateTas->isEmpty()) {
            return [
                'has_live_coding_tasks' => !empty($items),
                'active_count' => $lcStats['active_count'] ?? 0,
                'seuil_atteint_count' => $lcStats['seuil_atteint_count'] ?? 0,
                'items' => $items,
            ];
        }

        $allApprenantIds = $candidateTas
            ->flatMap(fn ($ta) => $ta->realisationTaches->map(fn ($rt) => $rt->realisationProjet?->apprenant_id))
            ->filter()
            ->unique()
            ->values();

        $competencesPctByApprenant = $allApprenantIds->isNotEmpty()
            ? RealisationCompetence::query()
                ->whereIn('apprenant_id', $allApprenantIds)
                ->selectRaw('apprenant_id, AVG(COALESCE(progression_cache, 0)) as avg_pct')
                ->groupBy('apprenant_id')
                ->pluck('avg_pct', 'apprenant_id')
            : collect();

        $allRtIds = $candidateTas->flatMap(fn ($ta) => $ta->realisationTaches->pluck('id'))->values();
        $firstInProgressHist = $allRtIds->isNotEmpty()
            ? HistoriqueRealisationTache::query()
                ->whereIn('realisation_tache_id', $allRtIds)
                ->whereNotNull('dateModification')
                ->orderBy('dateModification', 'asc')
                ->get()
                ->groupBy('realisation_tache_id')
                ->map(fn ($rows) => $rows->first()?->dateModification)
            : collect();

        $realisationTacheService = app(RealisationTacheService::class);
        $hasProjetFilter = !empty($scopeFilters['projet_ids']);
        $etatsExclus = ['PAUSED', 'NOT_VALIDATED', 'ABSENT'];
        $etatsRealises = ['TO_APPROVE', 'EN_EVALUATION', 'APPROVED', 'READY_FOR_LIVE_CODING', 'IN_LIVE_CODING', 'VALIDE_INTERMEDIAIRE'];
        $etatsValidesProjet = ['APPROVED', 'VALIDE_INTERMEDIAIRE'];

        $groupedCandidates = $candidateTas->groupBy('affectation_projet_id');
        foreach ($groupedCandidates as $affTas) {
            $scored = $affTas->map(function ($ta) use ($activeCodes) {
                $rts = $ta->realisationTaches;
                $lcCount = $rts->filter(fn ($rt) => in_array(optional($rt->etatRealisationTache?->workflowTache)->code, ['IN_LIVE_CODING', 'READY_FOR_LIVE_CODING'], true))->count();
                $ipCount = $rts->filter(fn ($rt) => optional($rt->etatRealisationTache?->workflowTache)->code === 'IN_PROGRESS')->count();
                $pausedCount = $rts->filter(fn ($rt) => optional($rt->etatRealisationTache?->workflowTache)->code === 'PAUSED')->count();

                return [
                    'ta' => $ta,
                    'lc_count' => $lcCount,
                    'ip_count' => $ipCount,
                    'paused_count' => $pausedCount,
                    'score' => [$lcCount + $ipCount, $lcCount, $pausedCount, -((int) ($ta->tache?->ordre ?? 9999))],
                ];
            })->sort(fn ($a, $b) => $b['score'] <=> $a['score'])->values();

            $selectedList = $hasProjetFilter
                ? $scored->filter(fn ($entry) => ($entry['lc_count'] + $entry['ip_count']) > 0)->take(3)
                : $scored->take(1);

            if ($selectedList->isEmpty()) {
                $selectedList = $scored->take(1);
            }

            foreach ($selectedList as $entry) {
                $ta = $entry['ta'];
                $realisationTaches = $ta->realisationTaches;
                $actives = $realisationTaches->filter(
                    fn ($rt) => !in_array(optional($rt->etatRealisationTache?->workflowTache)->code, $etatsExclus, true)
                );
                $realisees = $actives->filter(
                    fn ($rt) => in_array(optional($rt->etatRealisationTache?->workflowTache)->code, $etatsRealises, true)
                );

                $activesCount = $actives->count();
                $realiseesCount = $realisees->count();
                $progression = $activesCount > 0 ? round(($realiseesCount / $activesCount) * 100, 1) : 0.0;
                $parcours = $realisationTacheService->resolveParcoursNiveau($ta->tache);

                $realisationsTache = [];
                foreach ($realisationTaches as $rt) {
                    $code = optional($rt->etatRealisationTache?->workflowTache)->code ?? 'TODO';
                    if (!in_array($code, $activeCodes, true)) {
                        continue;
                    }
                    $etatNom = $rt->etatRealisationTache?->nom ?? $code;
                    $app = $rt->realisationProjet?->apprenant;
                    $aid = $app?->id;
                    $debutRaw = $rt->dateDebut ?? $firstInProgressHist->get($rt->id) ?? $rt->created_at;
                    $debutCarbon = $debutRaw ? Carbon::parse($debutRaw) : null;

                    $rpTaches = $rt->realisationProjet?->realisationTaches ?? collect();
                    $totalProjetTaches = $rpTaches->count();
                    $validesProjetTaches = $rpTaches->filter(
                        fn ($prt) => in_array(optional($prt->etatRealisationTache?->workflowTache)->code, $etatsValidesProjet, true)
                    )->count();

                    $compPct = ($aid && $competencesPctByApprenant->has($aid))
                        ? (int) round((float) $competencesPctByApprenant->get($aid))
                        : null;

                    $etatOrder = match ($code) {
                        'IN_LIVE_CODING', 'READY_FOR_LIVE_CODING' => 0,
                        'IN_PROGRESS' => 1,
                        'PAUSED' => 2,
                        default => 3,
                    };

                    $realisationsTache[] = [
                        'realisation_tache_id' => $rt->id,
                        'apprenant_id' => $aid,
                        'apprenant_nom' => $app
                            ? (trim(($app->nom ?? '') . ' ' . ($app->prenom ?? '')) ?: (string) $app)
                            : 'Apprenant',
                        'etat_code' => $code,
                        'etat_nom' => $etatNom,
                        'etat_order' => $etatOrder,
                        'date_debut_ts' => $debutCarbon?->timestamp ?? PHP_INT_MAX,
                        'date_debut_label' => $debutCarbon ? $debutCarbon->format('d/m H:i') : '—',
                        'taches_validees_projet' => $validesProjetTaches . ' / ' . $totalProjetTaches,
                        'progression_competence_pct' => $compPct,
                    ];
                }

                usort($realisationsTache, static function (array $a, array $b): int {
                    if ($a['etat_order'] !== $b['etat_order']) {
                        return $a['etat_order'] <=> $b['etat_order'];
                    }

                    return $a['date_debut_ts'] <=> $b['date_debut_ts'];
                });

                $items[] = [
                    'mode' => 'encadrement_actif',
                    'parcours_code' => $parcours['parcours_code'],
                    'tache_affectation_id' => $ta->id,
                    'affectation_projet_id' => $ta->affectation_projet_id,
                    'tache_id' => $ta->tache_id,
                    'tache_titre' => $ta->tache?->titre ?? 'Tâche en cours',
                    'tuto_url' => $ta->tache?->chapitre?->lien ?: null,
                    'projet_id' => $ta->affectationProjet?->projet_id,
                    'projet_titre' => $ta->affectationProjet?->projet?->titre ?? '-',
                    'groupe_id' => $ta->affectationProjet?->groupe_id,
                    'groupe_nom' => $ta->affectationProjet?->groupe?->code ?? ($ta->affectationProjet?->groupe?->nom ?? '-'),
                    'actives_count' => $activesCount,
                    'realisees_count' => $realiseesCount,
                    'progression' => $progression,
                    'seuil' => $ta->getSeuilLiveCoding(),
                    'seuil_atteint' => false,
                    'manquants_pour_seuil' => 0,
                    'is_running' => $entry['lc_count'] > 0,
                    'is_collectif_valide' => false,
                    'selected_realisation_tache_id' => null,
                    'selected_apprenant_nom' => null,
                    'selected_statut_code' => null,
                    'in_live_coding_count' => $entry['lc_count'],
                    'in_progress_count' => $entry['ip_count'],
                    'paused_count' => $entry['paused_count'],
                    'apprenants_en_cours' => $realisationsTache,
                    'realisations_tache' => $realisationsTache,
                ];
            }
        }

        return [
            'has_live_coding_tasks' => !empty($items),
            'active_count' => ($lcStats['active_count'] ?? 0) + count(array_filter($items, fn ($i) => ($i['mode'] ?? '') === 'encadrement_actif')),
            'seuil_atteint_count' => $lcStats['seuil_atteint_count'] ?? 0,
            'items' => $items,
        ];
    }

    /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }
}
