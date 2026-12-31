<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait RealisationTacheWidgetFileAttenteTrait
{
    /**
     * Calcule le KPI IND-104 (Attente avant passage Live Coding) sans fallback fictif ni écart KPI/Détail.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetFileAttenteKpi(array $scope = []): array
    {
        $detail = $this->getWidgetFileAttenteDetail($scope, true);
        if (($detail['etat_donnee'] ?? '') === 'AUCUN_ENREGISTREMENT') {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => $detail['message_etat'] ?? __('Aucune tâche Prototype évaluée en Live Coding sur ce périmètre.'),
                'data' => [],
            ];
        }

        if (($detail['etat_donnee'] ?? '') === 'NON_CALCULABLE') {
            return [
                'etat' => 'NON_CALCULABLE',
                'message_etat' => __('Aucun passage ou attente mesuré sur ce périmètre.'),
                'data' => [
                    'total_en_attente' => $detail['total_en_attente'] ?? 0,
                    'total_en_cours' => $detail['total_en_cours'] ?? 0,
                ],
            ];
        }

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'data' => [
                'delai_moyen_minutes' => $detail['delai_moyen_minutes'],
                'delai_moyen_formate' => $detail['delai_moyen_formate'],
                'total_en_attente' => $detail['total_en_attente'],
                'total_en_cours' => $detail['total_en_cours'],
                'seuil_fluide_minutes' => $detail['seuil_fluide_minutes'],
                'seuil_vigilance_minutes' => $detail['seuil_vigilance_minutes'],
                'sample_size' => $detail['sample_size'] ?? 0,
            ],
        ];
    }

    /**
     * Analyse détaillée IND-104 (requête unique N2 sans N+1, anonymisable pour le chercheur).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getWidgetFileAttenteDetail(array $filters = [], bool $isAnonymized = false): array
    {
        $param = app(ParametrePedagogiqueService::class);
        $projetId = $filters['projet_id'] ?? null;
        $dureeSolo = $param->getFileDureePassageSoloMinutes($projetId);
        $dureeGroupe = $param->getFileDureePassageGroupeMinutes($projetId);
        $seuilFluide = $param->getFileSeuilFluideMinutes($projetId);
        $seuilVigilance = $param->getFileSeuilVigilanceMinutes($projetId);

        $affectations = $this->buildWidgetTacheAffectationsQuery($filters, false)
            ->with(['projet.formateur', 'groupe'])
            ->get();

        if ($affectations->isEmpty()) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune affectation trouvée sur ce périmètre.'),
                'file_active' => [],
                'en_cours' => null,
                'en_cours_list' => [],
                'soutenances_recentes' => [],
                'benchmark' => [],
            ];
        }

        $hasCacheCol = Schema::hasColumn('realisation_taches', 'cache_date_entree_file');
        $affIds = $affectations->pluck('id')->all();

        $tachesQuery = RealisationTache::query()
            ->whereHas('realisationProjet', static fn ($q) => $q->whereIn('affectation_projet_id', $affIds))
            ->whereHas('tache.phaseEvaluation', static fn ($q) => $q->where('code', 'N2'))
            ->with(['realisationProjet.apprenant', 'realisationProjet:id,affectation_projet_id,apprenant_id', 'tache', 'etatRealisationTache.workflowTache']);

        if ($hasCacheCol) {
            $tachesQuery->orderByRaw('CASE WHEN cache_date_entree_file IS NOT NULL THEN cache_date_entree_file ELSE updated_at END ASC');
        } else {
            $tachesQuery->orderBy('updated_at', 'asc');
        }

        $allTachesN2 = $tachesQuery->get();
        if ($allTachesN2->isEmpty()) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune soutenance Prototype enregistrée sur ce périmètre.'),
                'file_active' => [],
                'en_cours' => null,
                'en_cours_list' => [],
                'soutenances_recentes' => [],
                'benchmark' => [],
            ];
        }

        $tachesByAff = $allTachesN2->groupBy(static fn ($t) => (int) ($t->realisationProjet?->affectation_projet_id ?? 0));
        $fileActive = [];
        $enCoursList = [];
        $soutenancesRecentes = [];
        $benchmark = [];
        $allDelaisIndividuels = [];
        $globalFileIdx = 0;
        $globalCoursIdx = 0;
        $globalSoutenanceIdx = 0;

        foreach ($affectations as $aff) {
            /** @var Collection<int, RealisationTache> $taches */
            $taches = $tachesByAff->get((int) $aff->id, collect());
            $attenteAff = $taches->filter(static fn ($t) => optional($t->etatRealisationTache?->workflowTache)->code === WorkflowTacheEnum::READY_FOR_LIVE_CODING->value)->values();
            $coursAff = $taches->filter(static fn ($t) => optional($t->etatRealisationTache?->workflowTache)->code === WorkflowTacheEnum::IN_LIVE_CODING->value)->values();

            $delaisAff = $taches->pluck('cache_delai_attente_minutes')
                ->filter(static fn ($v) => $v !== null)
                ->map(static fn ($v) => (int) $v);

            foreach ($delaisAff as $dVal) {
                $allDelaisIndividuels[] = $dVal;
            }

            foreach ($coursAff as $cTask) {
                $globalCoursIdx++;
                $appr = $cTask->realisationProjet?->apprenant;
                $debut = $cTask->cache_date_debut_live_coding ?? $cTask->updated_at ?? now();
                $dureeMin = max(0, (int) Carbon::parse($debut)->diffInMinutes(now()));
                $entry = [
                    'apprenant_nom' => $isAnonymized
                        ? __('Apprenant en passage #:num', ['num' => $globalCoursIdx])
                        : trim(($appr?->prenom ?? '') . ' ' . ($appr?->nom ?? __('Apprenant'))),
                    'groupe_code' => $aff->groupe?->code ?? __('Groupe'),
                    'tache_titre' => \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle($cTask->tache?->titre) ?: __('Prototype'),
                    'duree_en_cours_formate' => ParametrePedagogiqueService::formatDureeMinutes($dureeMin),
                ];
                if (!$isAnonymized) {
                    $entry['id'] = $cTask->id;
                }
                $enCoursList[] = $entry;
            }

            foreach ($attenteAff as $idx => $t) {
                $globalFileIdx++;
                $entree = $t->cache_date_entree_file ?? $t->updated_at ?? now();
                $minAttente = max(0, (int) Carbon::parse($entree)->diffInMinutes(now()));
                $delaisAff->push($minAttente);
                $allDelaisIndividuels[] = $minAttente;

                $appr = $t->realisationProjet?->apprenant;
                $rang = $idx + ($coursAff->isNotEmpty() ? 2 : 1);
                $row = [
                    'apprenant_nom' => $isAnonymized
                        ? __('Apprenant #:num', ['num' => $globalFileIdx])
                        : trim(($appr?->prenom ?? '') . ' ' . ($appr?->nom ?? __('Apprenant'))),
                    'groupe_code' => $aff->groupe?->code ?? __('Groupe'),
                    'tache_titre' => \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle($t->tache?->titre) ?: __('Prototype'),
                    'rang' => $rang,
                    'minutes_attente' => $minAttente,
                    'temps_attente_formate' => ParametrePedagogiqueService::formatDureeMinutes($minAttente),
                    'temps_estime_formate' => ParametrePedagogiqueService::formatDureeMinutes(($rang - 1) * $dureeSolo),
                ];
                if (!$isAnonymized) {
                    $row['id'] = $t->id;
                }
                $fileActive[] = $row;
            }

            foreach ($taches->whereNotNull('cache_delai_attente_minutes')->take(5) as $ht) {
                $globalSoutenanceIdx++;
                $appr = $ht->realisationProjet?->apprenant;
                $sRow = [
                    'apprenant_nom' => $isAnonymized
                        ? __('Apprenant #:num', ['num' => $globalSoutenanceIdx])
                        : trim(($appr?->prenom ?? '') . ' ' . ($appr?->nom ?? __('Apprenant'))),
                    'tache_titre' => \Modules\PkgCreationTache\Models\Tache::formatDisplayTitle($ht->tache?->titre) ?: __('Prototype'),
                    'delai_formate' => ParametrePedagogiqueService::formatDureeMinutes((float) $ht->cache_delai_attente_minutes),
                    'decision' => $ht->etatRealisationTache?->nom ?? __('Évalué'),
                ];
                if (!$isAnonymized) {
                    $sRow['id'] = $ht->id;
                }
                $soutenancesRecentes[] = $sRow;
            }

            $moyAff = $delaisAff->isNotEmpty() ? (int) round($delaisAff->avg()) : null;
            $benchmark[] = [
                'affectation_id' => $aff->id,
                'groupe_code' => $aff->groupe?->code ?? __('Groupe'),
                'projet_titre' => $aff->projet?->titre ?? __('Session'),
                'total_en_attente' => $attenteAff->count(),
                'delai_moyen_minutes' => $moyAff,
                'delai_moyen_formate' => $moyAff !== null ? ParametrePedagogiqueService::formatDureeMinutes($moyAff) : '--',
            ];
        }

        if (empty($allDelaisIndividuels)) {
            return [
                'etat_donnee' => 'NON_CALCULABLE',
                'message_etat' => __('Aucun passage ou attente mesuré sur ce périmètre.'),
                'affectation_active' => $affectations->first(),
                'total_en_attente' => count($fileActive),
                'total_en_cours' => count($enCoursList),
                'file_active' => $fileActive,
                'en_cours' => $enCoursList[0] ?? null,
                'en_cours_list' => $enCoursList,
                'soutenances_recentes' => array_slice($soutenancesRecentes, 0, 10),
                'benchmark' => $benchmark,
            ];
        }

        $delaiGlobal = (int) round(array_sum($allDelaisIndividuels) / count($allDelaisIndividuels));

        return [
            'etat_donnee' => 'DISPONIBLE',
            'affectation_active' => $affectations->first(),
            'delai_moyen_minutes' => $delaiGlobal,
            'delai_moyen_formate' => ParametrePedagogiqueService::formatDureeMinutes($delaiGlobal),
            'total_en_attente' => count($fileActive),
            'total_en_cours' => count($enCoursList),
            'seuil_fluide_minutes' => $seuilFluide,
            'seuil_vigilance_minutes' => $seuilVigilance,
            'sample_size' => count($allDelaisIndividuels),
            'temps_estime_solo_formate' => ParametrePedagogiqueService::formatDureeMinutes(count($fileActive) * $dureeSolo),
            'temps_estime_groupe_formate' => ParametrePedagogiqueService::formatDureeMinutes((int) (ceil(count($fileActive) / 4) * $dureeGroupe)),
            'en_cours' => $enCoursList[0] ?? null,
            'en_cours_list' => $enCoursList,
            'file_active' => $fileActive,
            'soutenances_recentes' => array_slice($soutenancesRecentes, 0, 10),
            'benchmark' => $benchmark,
        ];
    }
}
