<?php

namespace Modules\PkgRealisationTache\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgCreationTache\Models\Tache;
use Modules\Core\Services\ActiveAnneeFormationService;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Services\Base\BaseTacheAffectationService;
use Modules\PkgRealisationTache\Services\Traits\TacheAffectation\TacheAffectationEncadrementWidgetTrait;

/**
 * Service métier TacheAffectation — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class TacheAffectationService extends BaseTacheAffectationService
{
    use TacheAffectationEncadrementWidgetTrait;

    protected array $index_with_relations = [
        'tache',
        'affectationProjet.projet',
        'affectationProjet.groupe',
    ];

    protected array $inlineEditableFields = [
        'tache_id',
        'affectation_projet_id',
        'pourcentage_realisation_cache',
        'seuil_live_coding',
    ];

    protected array $inlineFieldTypes = [
        'tache_id' => 'select',
        'affectation_projet_id' => 'select',
        'pourcentage_realisation_cache' => 'number',
        'seuil_live_coding' => 'number',
    ];

    /**
     * Enrichit la sérialisation JSON V3 avec les libellés de projet/groupe et le seuil Live Coding.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        if ($item instanceof TacheAffectation) {
            $item->loadMissing(['tache', 'affectationProjet.projet', 'affectationProjet.groupe']);
        }

        $data = parent::serializeItem($item);

        $affectation = $item->affectationProjet;
        $tache = $item->tache;

        $data['tache_titre'] = $tache?->titre ?? '—';
        $data['affectationProjet_label'] = $affectation ? trim((string) $affectation) : '—';
        $data['projet_titre'] = $affectation?->projet?->titre ?? '—';
        $data['groupe_code'] = $affectation?->groupe?->code ?? ($affectation?->groupe?->nom ?? '—');
        $data['is_live_coding_task'] = (bool) ($tache?->is_live_coding_task ?? false);
        $data['seuil_effectif'] = method_exists($item, 'getSeuilLiveCoding')
            ? $item->getSeuilLiveCoding()
            : ($item->seuil_live_coding ?? 50);
        $data['apprenant_live_coding_nom'] = is_array($item->apprenant_live_coding_cache)
            ? ($item->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return $data;
    }

    /**
     * Met à jour le champ `pourcentage_realisation_cache` d’une TacheAffectation,
     * en fonction des tâches réellement réalisées par les apprenants.
     */
    public function mettreAjourTacheProgression(TacheAffectation $tacheAffectation): void
    {
        $realisationTaches = $tacheAffectation->realisationTaches;

        if ($realisationTaches->isEmpty()) {
            $tacheAffectation->update(['pourcentage_realisation_cache' => 0]);
            return;
        }

        $etatsExclus = ['PAUSED', 'NOT_VALIDATED', 'ABSENT'];
        $etatCodesRealises = ['TO_APPROVE', 'EN_EVALUATION', 'APPROVED', 'READY_FOR_LIVE_CODING', 'IN_LIVE_CODING', 'VALIDE_INTERMEDIAIRE'];

        $tachesActives = $realisationTaches->filter(function ($tache) use ($etatsExclus) {
            return !in_array(optional($tache->etatRealisationTache?->workflowTache)->code, $etatsExclus, true);
        });

        if ($tachesActives->isEmpty()) {
            $tacheAffectation->update(['pourcentage_realisation_cache' => 0]);
            return;
        }

        $realisees = $tachesActives->filter(function ($tache) use ($etatCodesRealises) {
            return in_array(optional($tache->etatRealisationTache?->workflowTache)->code, $etatCodesRealises, true);
        })->count();

        $progression = round(($realisees / $tachesActives->count()) * 100, 2);

        $tacheAffectation->update(['pourcentage_realisation_cache' => $progression]);
    }

    public function lancerLiveCodingSiEligible(TacheAffectation $tacheAffectation, bool $forceSelect = false): void
    {
        $tacheAffectation->loadMissing([
            'tache',
            'affectationProjet.projet',
            'realisationTaches.etatRealisationTache.workflowTache',
            'realisationTaches.realisationProjet.apprenant',
        ]);

        if (!$forceSelect && !$tacheAffectation->tache?->is_live_coding_task) {
            return;
        }

        if (!empty($tacheAffectation->date_fin_live_coding_collectif)) {
            return;
        }

        $alreadySelected = $tacheAffectation->realisationTaches->contains(function (RealisationTache $rt): bool {
            $code = optional($rt->etatRealisationTache?->workflowTache)->code;
            return (bool) $rt->is_live_coding || in_array($code, ['READY_FOR_LIVE_CODING', 'IN_LIVE_CODING'], true);
        });
        if ($alreadySelected) {
            return;
        }

        $hasPlanCol = Schema::hasColumn('tache_affectations', 'date_live_coding_planifiee');
        $isScheduleReached = $hasPlanCol
            && !empty($tacheAffectation->date_live_coding_planifiee)
            && Carbon::parse($tacheAffectation->date_live_coding_planifiee)->lte(now());

        $seuilRequis = $tacheAffectation->getSeuilLiveCoding();
        $isThresholdReached = ($tacheAffectation->pourcentage_realisation_cache ?? 0) >= $seuilRequis;

        if (!$forceSelect && !$isScheduleReached && !$isThresholdReached) {
            return;
        }

        $apprenantSelectionne = $this->selectBestLiveCodingCandidate($tacheAffectation, true);
        if (!$apprenantSelectionne) {
            return;
        }

        $this->assignLiveCodingPresenter($tacheAffectation, $apprenantSelectionne);
    }

    /**
     * Sélectionne le meilleur apprenant candidat pour présenter le Live Coding :
     * 1) Apprenants ayant soumis/validé (TO_APPROVE, EN_EVALUATION, APPROVED, VALIDE_INTERMEDIAIRE)
     * 2) Repli actif (IN_PROGRESS, puis BESOIN_AIDE/EN_REMEDIATION/PAUSED) si seuil atteint ou lancement forcé.
     */
    protected function selectBestLiveCodingCandidate(TacheAffectation $tacheAffectation, bool $allowActiveFallback = true): ?RealisationTache
    {
        $rts = $tacheAffectation->realisationTaches()
            ->with([
                'etatRealisationTache.workflowTache',
                'realisationProjet.apprenant',
                'tacheAffectation.affectationProjet.projet.formateur',
            ])
            ->get()
            ->filter(fn (RealisationTache $rt): bool => !$rt->is_live_coding && !empty($rt->realisationProjet?->apprenant_id));

        if ($rts->isEmpty()) {
            return null;
        }

        $priorityCodes = ['TO_APPROVE', 'EN_EVALUATION', 'APPROVED', 'VALIDE_INTERMEDIAIRE'];
        $tachesEligibles = $rts->filter(
            fn (RealisationTache $rt): bool => in_array(optional($rt->etatRealisationTache?->workflowTache)->code, $priorityCodes, true)
        );

        if ($tachesEligibles->isEmpty() && $allowActiveFallback) {
            $tachesEligibles = $rts->filter(
                fn (RealisationTache $rt): bool => optional($rt->etatRealisationTache?->workflowTache)->code === 'IN_PROGRESS'
            );
        }

        if ($tachesEligibles->isEmpty() && $allowActiveFallback) {
            $tachesEligibles = $rts->filter(
                fn (RealisationTache $rt): bool => in_array(
                    optional($rt->etatRealisationTache?->workflowTache)->code,
                    ['BESOIN_AIDE', 'EN_REMEDIATION', 'PAUSED', 'TODO'],
                    true
                )
            );
        }

        if ($tachesEligibles->isEmpty()) {
            return null;
        }

        $anneeDebut = app(ActiveAnneeFormationService::class)->getActiveAnneeFormation()?->date_debut
            ?? (new AnneeFormationService())->getCurrentAnneeFormation()?->date_debut
            ?? now()->startOfYear();

        return $tachesEligibles->sortBy(function (RealisationTache $rt) use ($anneeDebut): array {
            $apprenantId = $rt->realisationProjet->apprenant_id;
            $priorCount = RealisationTache::whereHas('realisationProjet', fn ($q) => $q->where('apprenant_id', $apprenantId))
                ->where('is_live_coding', true)
                ->where('updated_at', '>=', $anneeDebut)
                ->count();

            return [$priorCount, $rt->updated_at?->timestamp ?? PHP_INT_MAX, (int) $rt->id];
        })->first();
    }

    /**
     * Désigne officiellement un apprenant comme présentateur (`READY_FOR_LIVE_CODING`),
     * met à jour le cache Live Coding et notifie l'apprenant.
     */
    protected function assignLiveCodingPresenter(TacheAffectation $tacheAffectation, RealisationTache $apprenantSelectionne): void
    {
        $formateurId = $tacheAffectation->affectationProjet?->projet?->formateur_id;

        $etatLiveCoding = EtatRealisationTache::whereHas('workflowTache', fn ($q) => $q->where('code', 'READY_FOR_LIVE_CODING'))
            ->where('formateur_id', $formateurId)
            ->first()
            ?? EtatRealisationTache::whereHas('workflowTache', fn ($q) => $q->where('code', 'READY_FOR_LIVE_CODING'))
                ->first();

        if (!$etatLiveCoding) {
            return;
        }

        RealisationTache::withoutGlobalScopes()
            ->where('tache_affectation_id', $tacheAffectation->id)
            ->where('id', '!=', $apprenantSelectionne->id)
            ->where('is_live_coding', true)
            ->update(['is_live_coding' => false]);

        $apprenantSelectionne->update([
            'is_live_coding' => true,
            'etat_realisation_tache_id' => $etatLiveCoding->id,
        ]);

        $apprenantNom = trim((string) $apprenantSelectionne->realisationProjet?->apprenant) ?: 'Apprenant';
        $tacheAffectation->update([
            'apprenant_live_coding_cache' => [
                'apprenant' => $apprenantNom,
                'realisation_tache_id' => $apprenantSelectionne->id,
                'date' => now()->toDateTimeString(),
            ],
        ]);

        $apprenantSelectionne->loadMissing(['tache:id,titre', 'realisationProjet.apprenant:id,user_id']);
        $apprenantUserId = $apprenantSelectionne->realisationProjet?->apprenant?->user_id;
        if ($apprenantUserId) {
            $tacheTitre = (string) ($apprenantSelectionne->tache?->titre ?? __('Tâche'));
            app(NotificationService::class)->notifyLearnerSafe(
                (int) $apprenantUserId,
                __('Passage en Live Coding : :titre', ['titre' => $tacheTitre]),
                __('Vous avez été sélectionné pour présenter la tâche « :titre » en Live Coding.', ['titre' => $tacheTitre]),
                [
                    'lien' => NotificationService::realisationTacheLink((int) $apprenantSelectionne->id),
                    'realisationTache' => (int) $apprenantSelectionne->id,
                ],
                NotificationType::LIVE_CODING->value,
                NotificationService::PRIORITY_HIGH,
                true,
                "live_coding:{$apprenantSelectionne->id}"
            );
        }
    }

    protected function getDatePlanifieeHhmm(TacheAffectation $ta): ?string
    {
        if (!Schema::hasColumn('tache_affectations', 'date_live_coding_planifiee')) {
            return null;
        }
        $raw = $ta->date_live_coding_planifiee;
        if (empty($raw)) {
            return null;
        }

        return Carbon::parse($raw)->format('H:i');
    }

    /**
     * Récupère ou crée une TacheAffectation.
     */
    public function getOrCreateTacheAffectation(Tache $tache, AffectationProjet $affectationProjet): TacheAffectation
    {
        $tacheAffectation = $this->model->where('tache_id', $tache->id)
            ->where('affectation_projet_id', $affectationProjet->id)
            ->first();

        if (!$tacheAffectation) {
            $seuil = $tache->seuil_live_coding ?? $affectationProjet->seuil_live_coding ?? 50;
            $tacheAffectation = $this->create([
                'tache_id' => $tache->id,
                'affectation_projet_id' => $affectationProjet->id,
                'seuil_live_coding' => $seuil,
                'date_debut' => $tache->dateDebut ?? now(),
                'date_fin' => $tache->dateFin ?? now()->addWeek(),
            ]);
        }

        return $tacheAffectation;
    }

    /**
     * Retourne l'état du Live Coding collectif / tutoriel pour l'encadrement Formateur (KPI + W-03/W-05).
     */
    public function getLiveCodingTutorielActif(?int $formateurId = null, ?int $apprenantId = null, array $scopeFilters = [], bool $includeRunning = true): array
    {
        $query = $this->model->newQuery()
            ->with([
                'tache.chapitre',
                'affectationProjet.projet.formateur',
                'affectationProjet.groupe',
                'realisationTaches.etatRealisationTache.workflowTache',
                'realisationTaches.realisationProjet.apprenant',
                'realisationTaches.realisationProjet.realisationTaches.etatRealisationTache.workflowTache',
            ])
            ->whereHas('tache', fn ($q) => $q->where('is_live_coding_task', true))
            ->whereHas('affectationProjet.realisationProjets', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('etats_realisation_projet_id')
                        ->orWhereHas('etatsRealisationProjet', fn ($eq) => $eq->where('code', '!=', 'DONE'));
                });
            });

        if ($formateurId !== null) {
            $query->whereHas('affectationProjet.projet', fn ($q) => $q->where('formateur_id', $formateurId));
        }
        if ($apprenantId !== null) {
            $query->whereHas('realisationTaches.realisationProjet', fn ($q) => $q->where('apprenant_id', $apprenantId));
        }
        if (!empty($scopeFilters['groupe_ids'])) {
            $query->whereHas('affectationProjet', fn ($q) => $q->whereIn('groupe_id', $scopeFilters['groupe_ids']));
        }
        if (!empty($scopeFilters['projet_ids'])) {
            $query->whereHas('affectationProjet', fn ($q) => $q->whereIn('projet_id', $scopeFilters['projet_ids']));
        }

        $tacheAffectations = $query->orderByDesc('id')->get();
        if ($tacheAffectations->isEmpty()) {
            return [
                'has_live_coding_tasks' => false,
                'active_count' => 0,
                'seuil_atteint_count' => 0,
                'items' => [],
            ];
        }

        $allApprenantIds = $tacheAffectations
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

        $allRtIds = $tacheAffectations->flatMap(fn ($ta) => $ta->realisationTaches->pluck('id'))->values();
        $firstInProgressHist = $allRtIds->isNotEmpty()
            ? HistoriqueRealisationTache::query()
                ->whereIn('realisation_tache_id', $allRtIds)
                ->whereNotNull('dateModification')
                ->orderBy('dateModification', 'asc')
                ->get()
                ->groupBy('realisation_tache_id')
                ->map(fn ($rows) => $rows->first()?->dateModification)
            : collect();

        $etatsExclus = ['PAUSED', 'NOT_VALIDATED', 'ABSENT'];
        $etatsRealises = ['TO_APPROVE', 'EN_EVALUATION', 'APPROVED', 'READY_FOR_LIVE_CODING', 'IN_LIVE_CODING', 'VALIDE_INTERMEDIAIRE'];
        $etatsValidesProjet = ['APPROVED', 'VALIDE_INTERMEDIAIRE'];
        $items = [];
        $activeCount = 0;
        $seuilAtteintCount = 0;

        $slot1ByAffectation = [];
        $slot2ByAffectation = [];

        $affIdsAvecTaDate = $tacheAffectations
            ->filter(fn ($taItem) => !empty($taItem->date_fin_live_coding_collectif))
            ->pluck('affectation_projet_id')
            ->unique()
            ->all();

        foreach ($tacheAffectations as $ta) {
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
            $seuil = $ta->getSeuilLiveCoding();
            $seuilAtteint = $activesCount > 0 && $progression >= $seuil;

            $selectedRt = $realisationTaches->first(function ($rt) {
                $code = optional($rt->etatRealisationTache?->workflowTache)->code;
                return in_array($code, ['READY_FOR_LIVE_CODING', 'IN_LIVE_CODING'], true);
            }) ?? $realisationTaches->first(fn ($rt) => (bool) $rt->is_live_coding);

            $selectedCode = optional($selectedRt?->etatRealisationTache?->workflowTache)->code;
            $isRunning = in_array($selectedCode, ['READY_FOR_LIVE_CODING', 'IN_LIVE_CODING'], true);
            $isCollectifValide = !empty($ta->date_fin_live_coding_collectif)
                || (!in_array((int) $ta->affectation_projet_id, array_map('intval', $affIdsAvecTaDate), true)
                    && !empty($ta->affectationProjet?->date_fin_live_coding_collectif));
            $hasLiveCoding = $realisationTaches->contains(fn ($rt) => (bool) $rt->is_live_coding);
            $estTerminee = $activesCount === 0 || $realiseesCount >= $activesCount;

            if ((!$includeRunning && $isRunning) || (!$isRunning && ($hasLiveCoding || $estTerminee || $isCollectifValide))) {
                continue;
            }

            $prioVal = $ta->tache?->priorite;
            $rank = [
                is_numeric($prioVal) ? (int) $prioVal : PHP_INT_MAX,
                (int) ($ta->tache?->ordre ?? PHP_INT_MAX),
                (int) $ta->id,
            ];

            $entryData = [
                'rank' => $rank,
                'ta' => $ta,
                'activesCount' => $activesCount,
                'realiseesCount' => $realiseesCount,
                'progression' => $progression,
                'seuil' => $seuil,
                'seuilAtteint' => $seuilAtteint,
                'selectedRt' => $selectedRt,
                'selectedCode' => $selectedCode,
                'isRunning' => $isRunning,
                'isCollectifValide' => $isCollectifValide,
            ];

            $affId = (int) $ta->affectation_projet_id;
            $holdsAffectationForLc = $isRunning || ($seuilAtteint && !$isCollectifValide);
            if ($holdsAffectationForLc) {
                if (!isset($slot1ByAffectation[$affId]) || $rank < $slot1ByAffectation[$affId]['rank']) {
                    $slot1ByAffectation[$affId] = $entryData;
                }
            } else {
                if (!isset($slot2ByAffectation[$affId]) || $rank < $slot2ByAffectation[$affId]['rank']) {
                    $slot2ByAffectation[$affId] = $entryData;
                }
            }
        }

        $selectedEntries = [];
        $allAffIds = array_unique(array_merge(array_keys($slot1ByAffectation), array_keys($slot2ByAffectation)));
        foreach ($allAffIds as $affId) {
            if (isset($slot1ByAffectation[$affId])) {
                $selectedEntries[] = $slot1ByAffectation[$affId];
                continue;
            }
            if (isset($slot2ByAffectation[$affId])) {
                $selectedEntries[] = $slot2ByAffectation[$affId];
            }
        }

        foreach ($selectedEntries as $entry) {
            $ta = $entry['ta'];
            $realisationTaches = $ta->realisationTaches;
            $activesCount = $entry['activesCount'];
            $realiseesCount = $entry['realiseesCount'];
            $progression = $entry['progression'];
            $seuil = $entry['seuil'];
            $seuilAtteint = $entry['seuilAtteint'];
            $selectedRt = $entry['selectedRt'];
            $selectedCode = $entry['selectedCode'];
            $isRunning = $entry['isRunning'];
            $isCollectifValide = $entry['isCollectifValide'];

            if ($isRunning || ($seuilAtteint && !$isCollectifValide)) {
                $activeCount++;
            }
            if ($seuilAtteint) {
                $seuilAtteintCount++;
            }

            $selectedApprenant = $selectedRt?->realisationProjet?->apprenant;
            $selectedNom = $selectedApprenant
                ? (trim(($selectedApprenant->nom ?? '') . ' ' . ($selectedApprenant->prenom ?? '')) ?: (string) $selectedApprenant)
                : ($ta->apprenant_live_coding_cache['apprenant'] ?? null);

            $apprenantsEnCours = [];
            $realisationsTache = [];
            foreach ($realisationTaches as $rt) {
                $code = optional($rt->etatRealisationTache?->workflowTache)->code ?? 'TODO';
                $etatNom = $rt->etatRealisationTache?->nom ?? $code;
                $app = $rt->realisationProjet?->apprenant;
                $aid = $app?->id;
                $debutRaw = $rt->dateDebut ?? $firstInProgressHist->get($rt->id) ?? $rt->created_at;
                $debutCarbon = $debutRaw ? \Illuminate\Support\Carbon::parse($debutRaw) : null;

                $rpTaches = $rt->realisationProjet?->realisationTaches ?? collect();
                $totalProjetTaches = $rpTaches->count();
                $validesProjetTaches = $rpTaches->filter(
                    fn ($prt) => in_array(optional($prt->etatRealisationTache?->workflowTache)->code, $etatsValidesProjet, true)
                )->count();

                $compPct = ($aid && $competencesPctByApprenant->has($aid))
                    ? (int) round((float) $competencesPctByApprenant->get($aid))
                    : null;

                $etatOrder = match ($code) {
                    'READY_FOR_LIVE_CODING', 'IN_LIVE_CODING' => 0,
                    'IN_PROGRESS' => 1,
                    'TO_APPROVE', 'EN_EVALUATION' => 2,
                    'PAUSED', 'BESOIN_AIDE', 'EN_REMEDIATION', 'REVISION_NECESSAIRE' => 3,
                    'TODO', 'ABSENT' => 4,
                    default => 5,
                };

                $includeInRowList = true;
                if ($isRunning) {
                    $includeInRowList = $rt->is_live_coding || in_array($code, [
                        'IN_LIVE_CODING',
                        'READY_FOR_LIVE_CODING',
                        'IN_PROGRESS',
                        'PAUSED',
                        'TO_APPROVE',
                        'EN_EVALUATION',
                        'BESOIN_AIDE',
                        'EN_REMEDIATION',
                        'REVISION_NECESSAIRE',
                    ], true);
                }

                $rowItem = [
                    'realisation_tache_id' => $rt->id,
                    'apprenant_id' => $aid,
                    'apprenant_nom' => $app
                        ? (trim(($app->nom ?? '') . ' ' . ($app->prenom ?? '')) ?: (string) $app)
                        : 'Apprenant',
                    'etat_code' => $code,
                    'etat_nom' => $etatNom,
                    'etat_order' => $etatOrder,
                    'is_presenter' => (bool) $rt->is_live_coding || in_array($code, ['IN_LIVE_CODING', 'READY_FOR_LIVE_CODING'], true),
                    'date_debut_ts' => $debutCarbon?->timestamp ?? PHP_INT_MAX,
                    'date_debut_label' => $debutCarbon ? $debutCarbon->format('d/m H:i') : '—',
                    'taches_validees_projet' => $validesProjetTaches . ' / ' . $totalProjetTaches,
                    'progression_competence_pct' => $compPct,
                ];

                if ($includeInRowList) {
                    $realisationsTache[] = $rowItem;
                }
                if ($code === 'IN_PROGRESS') {
                    $apprenantsEnCours[] = $rowItem;
                }
            }

            usort($apprenantsEnCours, fn (array $a, array $b) => $a['date_debut_ts'] <=> $b['date_debut_ts']);
            usort($realisationsTache, function (array $a, array $b) {
                if ($a['etat_order'] !== $b['etat_order']) {
                    return $a['etat_order'] <=> $b['etat_order'];
                }

                return $a['date_debut_ts'] <=> $b['date_debut_ts'];
            });

            $requisPourSeuil = $activesCount > 0 ? (int) ceil(($seuil * $activesCount) / 100) : 0;
            $manquantsPourSeuil = max(0, $requisPourSeuil - $realiseesCount);

            $items[] = [
                'tache_affectation_id' => $ta->id,
                'affectation_projet_id' => $ta->affectation_projet_id,
                'tache_id' => $ta->tache_id,
                'tache_titre' => $ta->tache?->titre ?? 'Tâche Live Coding',
                'tuto_url' => $ta->tache?->chapitre?->lien ?: null,
                'projet_id' => $ta->affectationProjet?->projet_id,
                'projet_titre' => $ta->affectationProjet?->projet?->titre ?? '-',
                'groupe_id' => $ta->affectationProjet?->groupe_id,
                'groupe_nom' => $ta->affectationProjet?->groupe?->code ?? ($ta->affectationProjet?->groupe?->nom ?? '-'),
                'actives_count' => $activesCount,
                'realisees_count' => $realiseesCount,
                'progression' => $progression,
                'seuil' => $seuil,
                'seuil_atteint' => $seuilAtteint,
                'manquants_pour_seuil' => $manquantsPourSeuil,
                'is_live_coding_task' => (bool) ($ta->tache?->is_live_coding_task ?? false),
                'date_live_coding_planifiee_hhmm' => $this->getDatePlanifieeHhmm($ta),
                'is_running' => $isRunning,
                'is_collectif_valide' => $isCollectifValide,
                'selected_realisation_tache_id' => $selectedRt?->id,
                'selected_apprenant_nom' => $selectedNom,
                'selected_statut_code' => $selectedCode,
                'apprenants_en_cours' => $apprenantsEnCours,
                'realisations_tache' => $realisationsTache,
            ];
        }

        return [
            'has_live_coding_tasks' => !empty($items),
            'active_count' => $activeCount,
            'seuil_atteint_count' => $seuilAtteintCount,
            'items' => $items,
        ];
    }
}
