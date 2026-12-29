<?php

namespace Modules\PkgRealisationProjets\Services\Traits\RealisationProjet;

use Illuminate\Database\Eloquent\Builder;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait RealisationProjetWidgetAmorcageTrait
{
    /**
     * Construit la requête filtrée d'AffectationProjet pour les widgets de recherche.
     *
     * @param array<string, mixed> $scope
     */
    protected function buildWidgetAffectationsQuery(array $scope, bool $sessionsOnly = true): Builder
    {
        $query = AffectationProjet::query();

        if (!empty($scope['projet_id'])) {
            $query->where('projet_id', (int) $scope['projet_id']);
        } elseif (!empty($scope['projet_ids'])) {
            $query->whereIn('projet_id', array_map('intval', $scope['projet_ids']));
        } elseif ($sessionsOnly) {
            $query->whereHas('projet', fn (Builder $q) => $q->sessionsFormation());
        }

        if (!empty($scope['groupe_id'])) {
            $query->where('groupe_id', (int) $scope['groupe_id']);
        } elseif (!empty($scope['groupe_ids'])) {
            $query->whereIn('groupe_id', array_map('intval', $scope['groupe_ids']));
        } elseif (!empty($scope['filiere_id'])) {
            $filiereId = (int) $scope['filiere_id'];
            $query->whereHas('groupe', fn (Builder $q) => $q->where('filiere_id', $filiereId));
        }

        if (!empty($scope['formateur_id'])) {
            $formateurId = (int) $scope['formateur_id'];
            $query->whereHas('projet', fn (Builder $q) => $q->where('formateur_id', $formateurId));
        }

        return $query;
    }

    /**
     * Calcule le KPI IND-100 (Temps d'amorçage) en s'appuyant prioritairement sur `PkgAbsences`.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetAmorcageKpi(array $scope = []): array
    {
        $sessionsOnly = empty($scope['projet_id']) && empty($scope['projet_ids']);
        $affectations = $this->buildWidgetAffectationsQuery($scope, $sessionsOnly)
            ->select(['id', 'projet_id', 'groupe_id', 'date_debut', 'cache_date_lancement'])
            ->with(['realisationProjets:id,affectation_projet_id,apprenant_id,cache_date_lancement,cache_date_premiere_soumission'])
            ->latest('date_debut')
            ->get();

        if ($affectations->isEmpty()) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune affectation de projet trouvée sur ce périmètre.'),
                'data' => [],
            ];
        }

        $param = app(ParametrePedagogiqueService::class);
        $seuilOptimal = $param->getSeuilAmorcageOptimalGroupeMinutes($scope['projet_id'] ?? null);
        $presenceCache = $this->preloadPkgAbsencesLaunchStatuses($affectations);
        $rpIds = $affectations->flatMap(static fn ($a) => $a->realisationProjets->pluck('id'))->all();
        $firstActivityMap = $this->preloadFirstNonTodoActivityDates($rpIds);

        $delaisPresents = [];
        $totalApprenants = 0;
        $nbAmorcesPresents = 0;
        $nbDemarrageAbsence = 0;
        $sourcesUsed = [];

        foreach ($affectations as $aff) {
            $effectiveLaunch = $this->resolveEffectiveLaunchTimestamp($aff);
            $dateFinSeance = $param->determinerFinSeanceLancement($effectiveLaunch, $aff->projet_id ?? null);

            foreach ($aff->realisationProjets as $rp) {
                $totalApprenants++;
                $attendance = $this->resolveLaunchAttendanceStatus(
                    $aff,
                    $rp,
                    $effectiveLaunch,
                    $dateFinSeance,
                    $presenceCache,
                    $firstActivityMap
                );
                $sourcesUsed[$attendance['source']] = true;

                $minutes = $this->resolveAmorcageMinutes($rp, $effectiveLaunch);

                if ($attendance['is_absent']) {
                    if ($minutes !== null) {
                        $nbDemarrageAbsence++;
                    }
                    continue;
                }

                if ($minutes === null) {
                    continue;
                }

                $delaisPresents[] = $minutes;
                $nbAmorcesPresents++;
            }
        }

        if ($totalApprenants === 0) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune réalisation apprenant enregistrée sur ce périmètre.'),
                'data' => [],
            ];
        }

        if (empty($delaisPresents)) {
            return [
                'etat' => 'NON_CALCULABLE',
                'message_etat' => __('Aucune première soumission en séance enregistrée pour calculer le délai moyen.'),
                'data' => [
                    'total_apprenants' => $totalApprenants,
                    'nb_amorces' => 0,
                ],
            ];
        }

        sort($delaisPresents);
        $countDelais = count($delaisPresents);
        $moyenne = (int) round(array_sum($delaisPresents) / $countDelais);
        $mediane = $countDelais % 2 === 1
            ? $delaisPresents[(int) floor($countDelais / 2)]
            : (int) round(($delaisPresents[$countDelais / 2 - 1] + $delaisPresents[$countDelais / 2]) / 2);

        $tauxAmorce = round((($nbAmorcesPresents + $nbDemarrageAbsence) / $totalApprenants) * 100, 1);

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'data' => [
                'delai_moyen_minutes' => $moyenne,
                'delai_moyen_formate' => ParametrePedagogiqueService::formatDureeMinutes($moyenne),
                'delai_median_minutes' => $mediane,
                'delai_median_formate' => ParametrePedagogiqueService::formatDureeMinutes($mediane),
                'taux_amorce_pourcentage' => $tauxAmorce,
                'nb_amorces' => $nbAmorcesPresents,
                'nb_demarrage_avec_absence' => $nbDemarrageAbsence,
                'total_apprenants' => $totalApprenants,
                'seuil_optimal_minutes' => $seuilOptimal,
                'seuil_optimal_formate' => ParametrePedagogiqueService::formatDureeMinutes($seuilOptimal),
                'dans_sla' => $moyenne <= $seuilOptimal,
                'presence_source' => $this->summarizePresenceSource($sourcesUsed),
                'sample_size' => $totalApprenants,
            ],
        ];
    }

    /**
     * @param array<string, bool> $sourcesUsed
     */
    protected function summarizePresenceSource(array $sourcesUsed): string
    {
        if (isset($sourcesUsed['pkg_absences'], $sourcesUsed['fallback_horaire'])) {
            return 'mixte';
        }

        if (isset($sourcesUsed['pkg_absences'])) {
            return 'pkg_absences';
        }

        return 'fallback_horaire';
    }
}
