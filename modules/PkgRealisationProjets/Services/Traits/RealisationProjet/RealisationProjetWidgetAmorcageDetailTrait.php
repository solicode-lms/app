<?php

namespace Modules\PkgRealisationProjets\Services\Traits\RealisationProjet;

use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait RealisationProjetWidgetAmorcageDetailTrait
{
    /**
     * Analyse détaillée IND-100 (anonymisable pour le rôle chercheur).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getWidgetAmorcageDetail(array $filters = [], bool $isAnonymized = false): array
    {
        $param = app(ParametrePedagogiqueService::class);
        $seuilOptimal = $param->getSeuilAmorcageOptimalGroupeMinutes($filters['projet_id'] ?? null);
        $sessionsOnly = empty($filters['projet_id'])
            && empty($filters['projet_ids'])
            && (($filters['filter_type'] ?? 'sessions') === 'sessions');

        $affectations = $this->buildWidgetAffectationsQuery($filters, $sessionsOnly)
            ->with([
                'groupe.filiere',
                'projet.formateur',
                'realisationProjets.apprenant:id,nom,prenom,matricule',
            ])
            ->latest('date_debut')
            ->get();

        $presenceCache = $this->preloadPkgAbsencesLaunchStatuses($affectations);
        $rpIds = $affectations->flatMap(static fn ($a) => $a->realisationProjets->pluck('id'))->all();
        $firstActivityMap = $this->preloadFirstNonTodoActivityDates($rpIds);

        $apprenants = [];
        $delaisPresents = [];
        $benchmarkSessions = [];
        $tranches = ['eclair' => 0, 'optimal' => 0, 'tardif' => 0, 'absence' => 0, 'critique' => 0];
        $sourcesUsed = [];
        $globalIndex = 0;

        foreach ($affectations as $aff) {
            $delaisSession = [];
            $totalSession = 0;
            $nbPresentsSession = 0;
            $nbAbsenceSession = 0;
            $effectiveLaunch = $this->resolveEffectiveLaunchTimestamp($aff);
            $dateFinSeance = $param->determinerFinSeanceLancement($effectiveLaunch, $aff->projet_id ?? null);

            foreach ($aff->realisationProjets as $rp) {
                $apprenant = $rp->apprenant;
                if (!$apprenant) {
                    continue;
                }

                $globalIndex++;
                $totalSession++;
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
                    $tranches['absence']++;
                    $nbAbsenceSession++;
                    $statutLabel = $attendance['source'] === 'pkg_absences'
                        ? __('Absent au lancement (PkgAbsences)')
                        : __('Démarrage avec absence');
                    $statutTone = 'warning';
                } elseif ($minutes !== null) {
                    $delaisPresents[] = $minutes;
                    $delaisSession[] = $minutes;
                    $nbPresentsSession++;
                    if ($minutes < 60) {
                        $tranches['eclair']++;
                        $statutLabel = __('Démarrage éclair');
                        $statutTone = 'success';
                    } elseif ($minutes <= $seuilOptimal) {
                        $tranches['optimal']++;
                        $statutLabel = __('Dans les temps');
                        $statutTone = 'info';
                    } else {
                        $tranches['tardif']++;
                        $statutLabel = __('Démarrage tardif');
                        $statutTone = 'amber';
                    }
                } else {
                    $tranches['critique']++;
                    $statutLabel = __('Non amorcé');
                    $statutTone = 'danger';
                }

                $row = [
                    'identifiant_anonyme' => __('Apprenant #:num', ['num' => $globalIndex]),
                    'nom_complet' => $isAnonymized
                        ? __('Apprenant #:num', ['num' => $globalIndex])
                        : trim(($apprenant->prenom ?? '') . ' ' . ($apprenant->nom ?? '')),
                    'groupe_code' => $aff->groupe->code ?? 'Groupe',
                    'projet_titre' => $aff->projet->titre ?? 'Projet',
                    'delai_minutes' => $minutes,
                    'delai_formate' => $minutes !== null ? ParametrePedagogiqueService::formatDureeMinutes($minutes) : '--',
                    'statut_label' => $statutLabel,
                    'statut_tone' => $statutTone,
                    'presence_source' => $attendance['source'],
                ];

                if (!$isAnonymized) {
                    $row['id'] = $apprenant->id;
                    $row['matricule'] = $apprenant->matricule ?? '-';
                }

                $apprenants[] = $row;
            }

            $moySession = !empty($delaisSession) ? (int) round(array_sum($delaisSession) / count($delaisSession)) : null;
            $benchmarkSessions[] = [
                'affectation_id' => $aff->id,
                'groupe_code' => $aff->groupe->code ?? 'Groupe',
                'projet_titre' => $aff->projet->titre ?? 'Projet',
                'total_apprenants' => $totalSession,
                'nb_amorces' => $nbPresentsSession,
                'nb_absences' => $nbAbsenceSession,
                'taux_presence' => $totalSession > 0 ? round(($nbPresentsSession / $totalSession) * 100, 1) : 0.0,
                'delai_moyen_minutes' => $moySession,
                'delai_moyen_formate' => $moySession !== null ? ParametrePedagogiqueService::formatDureeMinutes($moySession) : '--',
                'dans_sla' => $moySession !== null ? $moySession <= $seuilOptimal : null,
            ];
        }

        $totalApprenants = count($apprenants);
        $moyenne = !empty($delaisPresents) ? (int) round(array_sum($delaisPresents) / count($delaisPresents)) : null;
        sort($delaisPresents);
        $countD = count($delaisPresents);
        $mediane = $countD > 0
            ? ($countD % 2 === 1 ? $delaisPresents[(int) floor($countD / 2)] : (int) round(($delaisPresents[$countD / 2 - 1] + $delaisPresents[$countD / 2]) / 2))
            : null;
        $nbAmorces = $tranches['eclair'] + $tranches['optimal'] + $tranches['tardif'];

        return [
            'etat_donnee' => $totalApprenants === 0 ? 'AUCUN_ENREGISTREMENT' : ($moyenne === null ? 'NON_CALCULABLE' : 'DISPONIBLE'),
            'delai_moyen_minutes' => $moyenne,
            'delai_moyen_formate' => $moyenne !== null ? ParametrePedagogiqueService::formatDureeMinutes($moyenne) : '--',
            'delai_median_formate' => $mediane !== null ? ParametrePedagogiqueService::formatDureeMinutes($mediane) : '--',
            'seuil_optimal_minutes' => $seuilOptimal,
            'seuil_optimal_formate' => ParametrePedagogiqueService::formatDureeMinutes($seuilOptimal),
            'dans_sla' => $moyenne !== null ? $moyenne <= $seuilOptimal : null,
            'total_apprenants' => $totalApprenants,
            'nb_amorces' => $nbAmorces,
            'taux_presence' => $totalApprenants > 0 ? round(($nbAmorces / $totalApprenants) * 100, 1) : 0.0,
            'presence_source' => $this->summarizePresenceSource($sourcesUsed),
            'tranches' => $tranches,
            'benchmark_sessions' => $benchmarkSessions,
            'apprenants' => $apprenants,
        ];
    }
}
