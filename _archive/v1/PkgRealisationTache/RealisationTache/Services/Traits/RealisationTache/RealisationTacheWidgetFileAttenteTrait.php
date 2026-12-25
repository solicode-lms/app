<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgTableauBord\Services\ParametrePedagogiqueService;

trait RealisationTacheWidgetFileAttenteTrait
{
    /**
     * Calcule le KPI IND-104 (Délai moyen en file d'attente FIFO Live Coding N2) sans fallback fictif.
     *
     * @param array<string, mixed> $scope
     * @return array<string, mixed>
     */
    public function getWidgetFileAttenteKpi(array $scope = []): array
    {
        $affectations = $this->buildWidgetTacheAffectationsQuery($scope, false)
            ->with(['groupe', 'projet'])
            ->get();

        if ($affectations->isEmpty()) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune affectation de projet trouvée sur ce périmètre.'),
                'data' => [],
            ];
        }

        $param = app(ParametrePedagogiqueService::class);
        $seuilFluide = $param->getFileSeuilFluideMinutes($scope['projet_id'] ?? null);
        $seuilVigilance = $param->getFileSeuilVigilanceMinutes($scope['projet_id'] ?? null);

        $affIds = $affectations->pluck('id')->all();
        $tachesN2 = RealisationTache::query()
            ->whereHas('realisationProjet', fn ($q) => $q->whereIn('affectation_projet_id', $affIds))
            ->whereHas('tache.phaseEvaluation', fn ($q) => $q->where('code', 'N2'))
            ->with(['etatRealisationTache.workflowTache'])
            ->get();

        if ($tachesN2->isEmpty()) {
            return [
                'etat' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune tâche Live Coding N2 enregistrée sur ce périmètre.'),
                'data' => [],
            ];
        }

        $enAttente = $tachesN2->filter(fn ($t) => optional($t->etatRealisationTache?->workflowTache)->code === 'READY_FOR_LIVE_CODING');
        $enCours = $tachesN2->filter(fn ($t) => optional($t->etatRealisationTache?->workflowTache)->code === 'IN_LIVE_CODING');

        $delaisTermines = $tachesN2->pluck('cache_delai_attente_minutes')->filter(fn ($v) => $v !== null)->map(fn ($v) => (int) $v);
        $delaisActifs = $enAttente->map(function ($t) {
            $entree = $t->cache_date_entree_file ?? $t->updated_at ?? now();
            return max(0, (int) Carbon::parse($entree)->diffInMinutes(now()));
        });

        $tousDelais = $delaisTermines->concat($delaisActifs);
        if ($tousDelais->isEmpty()) {
            return [
                'etat' => 'NON_CALCULABLE',
                'message_etat' => __('Aucun passage ou attente en file FIFO mesuré sur ce périmètre.'),
                'data' => [
                    'total_en_attente' => $enAttente->count(),
                    'total_en_cours' => $enCours->count(),
                ],
            ];
        }

        $delaiMoyen = (int) round($tousDelais->avg());

        return [
            'etat' => 'DISPONIBLE',
            'message_etat' => '',
            'data' => [
                'delai_moyen_minutes' => $delaiMoyen,
                'delai_moyen_formate' => ParametrePedagogiqueService::formatDureeMinutes($delaiMoyen),
                'total_en_attente' => $enAttente->count(),
                'total_en_cours' => $enCours->count(),
                'seuil_fluide_minutes' => $seuilFluide,
                'seuil_vigilance_minutes' => $seuilVigilance,
                'sample_size' => $tousDelais->count(),
            ],
        ];
    }

    /**
     * Analyse détaillée IND-104 (console FIFO + soutenances récentes, anonymisable pour le chercheur).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getWidgetFileAttenteDetail(array $filters = [], bool $isAnonymized = false): array
    {
        $param = app(ParametrePedagogiqueService::class);
        $dureeSolo = $param->getFileDureePassageSoloMinutes($filters['projet_id'] ?? null);
        $dureeGroupe = $param->getFileDureePassageGroupeMinutes($filters['projet_id'] ?? null);
        $seuilFluide = $param->getFileSeuilFluideMinutes($filters['projet_id'] ?? null);
        $seuilVigilance = $param->getFileSeuilVigilanceMinutes($filters['projet_id'] ?? null);

        $affectations = $this->buildWidgetTacheAffectationsQuery($filters, false)
            ->with(['projet.formateur', 'groupe.formateurs'])
            ->get();

        if ($affectations->isEmpty()) {
            return [
                'etat_donnee' => 'AUCUN_ENREGISTREMENT',
                'message_etat' => __('Aucune affectation trouvée sur ce périmètre.'),
                'file_active' => [],
                'en_cours' => null,
                'soutenances_recentes' => [],
                'benchmark' => [],
            ];
        }

        $hasCacheCol = Schema::hasColumn('realisation_taches', 'cache_date_entree_file');
        $selectedAff = $affectations->first();
        $fileActive = [];
        $enCours = null;
        $soutenancesRecentes = [];
        $benchmark = [];
        $allDelais = [];

        foreach ($affectations as $aff) {
            $query = RealisationTache::query()
                ->whereHas('realisationProjet', fn ($q) => $q->where('affectation_projet_id', $aff->id))
                ->whereHas('tache.phaseEvaluation', fn ($q) => $q->where('code', 'N2'))
                ->with(['realisationProjet.apprenant', 'tache', 'etatRealisationTache.workflowTache']);

            if ($hasCacheCol) {
                $query->orderByRaw('CASE WHEN cache_date_entree_file IS NOT NULL THEN cache_date_entree_file ELSE updated_at END ASC');
            } else {
                $query->orderBy('updated_at', 'asc');
            }

            $taches = $query->get();
            $attenteAff = $taches->filter(fn ($t) => optional($t->etatRealisationTache?->workflowTache)->code === 'READY_FOR_LIVE_CODING')->values();
            $enCoursAff = $taches->first(fn ($t) => optional($t->etatRealisationTache?->workflowTache)->code === 'IN_LIVE_CODING');

            $delaisAff = $taches->pluck('cache_delai_attente_minutes')->filter(fn ($v) => $v !== null)->map(fn ($v) => (int) $v);
            foreach ($attenteAff as $idx => $t) {
                $entree = $t->cache_date_entree_file ?? $t->updated_at ?? now();
                $minAttente = max(0, (int) Carbon::parse($entree)->diffInMinutes(now()));
                $delaisAff->push($minAttente);

                $appr = $t->realisationProjet?->apprenant;
                $rang = $idx + ($enCoursAff ? 2 : 1);
                $estime = ($rang - 1) * $dureeSolo;
                $fileActive[] = [
                    'id' => $t->id,
                    'apprenant_nom' => $isAnonymized
                        ? ('Apprenant #' . ($idx + 1))
                        : trim(($appr?->prenom ?? '') . ' ' . ($appr?->nom ?? 'Apprenant')),
                    'groupe_code' => $aff->groupe?->code ?? 'Groupe',
                    'tache_titre' => $t->tache?->titre ?? 'Prototype N2',
                    'rang' => $rang,
                    'minutes_attente' => $minAttente,
                    'temps_attente_formate' => ParametrePedagogiqueService::formatDureeMinutes($minAttente),
                    'temps_estime_formate' => ParametrePedagogiqueService::formatDureeMinutes($estime),
                ];
            }

            if ($enCours === null && $enCoursAff) {
                $selectedAff = $aff;
                $appr = $enCoursAff->realisationProjet?->apprenant;
                $debut = $enCoursAff->cache_date_debut_live_coding ?? $enCoursAff->updated_at ?? now();
                $dureeMin = max(0, (int) Carbon::parse($debut)->diffInMinutes(now()));
                $enCours = [
                    'id' => $enCoursAff->id,
                    'apprenant_nom' => $isAnonymized
                        ? __('Apprenant en passage')
                        : trim(($appr?->prenom ?? '') . ' ' . ($appr?->nom ?? 'Apprenant')),
                    'tache_titre' => $enCoursAff->tache?->titre ?? 'Prototype N2',
                    'duree_en_cours_formate' => ParametrePedagogiqueService::formatDureeMinutes($dureeMin),
                ];
            }

            foreach ($taches->whereNotNull('cache_delai_attente_minutes')->take(5) as $sIdx => $ht) {
                $appr = $ht->realisationProjet?->apprenant;
                $soutenancesRecentes[] = [
                    'id' => $ht->id,
                    'apprenant_nom' => $isAnonymized
                        ? ('Apprenant #' . ($sIdx + 1))
                        : trim(($appr?->prenom ?? '') . ' ' . ($appr?->nom ?? 'Apprenant')),
                    'tache_titre' => $ht->tache?->titre ?? 'Prototype N2',
                    'delai_formate' => ParametrePedagogiqueService::formatDureeMinutes((float) $ht->cache_delai_attente_minutes),
                    'decision' => $ht->etatRealisationTache?->nom ?? 'Évalué',
                ];
            }

            $moyAff = $delaisAff->isNotEmpty() ? (int) round($delaisAff->avg()) : null;
            if ($moyAff !== null) {
                $allDelais[] = $moyAff;
            }

            $benchmark[] = [
                'affectation_id' => $aff->id,
                'groupe_code' => $aff->groupe?->code ?? 'Groupe',
                'projet_titre' => $aff->projet?->titre ?? 'Session',
                'total_en_attente' => $attenteAff->count(),
                'delai_moyen_minutes' => $moyAff,
                'delai_moyen_formate' => $moyAff !== null ? ParametrePedagogiqueService::formatDureeMinutes($moyAff) : '--',
            ];
        }

        $delaiGlobal = !empty($allDelais) ? (int) round(array_sum($allDelais) / count($allDelais)) : null;

        return [
            'etat_donnee' => $delaiGlobal === null && empty($fileActive) ? 'NON_CALCULABLE' : 'DISPONIBLE',
            'affectation_active' => $selectedAff,
            'delai_moyen_minutes' => $delaiGlobal,
            'delai_moyen_formate' => $delaiGlobal !== null ? ParametrePedagogiqueService::formatDureeMinutes($delaiGlobal) : '--',
            'total_en_attente' => count($fileActive),
            'total_en_cours' => $enCours ? 1 : 0,
            'seuil_fluide_minutes' => $seuilFluide,
            'seuil_vigilance_minutes' => $seuilVigilance,
            'temps_estime_solo_formate' => ParametrePedagogiqueService::formatDureeMinutes(count($fileActive) * $dureeSolo),
            'temps_estime_groupe_formate' => ParametrePedagogiqueService::formatDureeMinutes((int) (ceil(count($fileActive) / 4) * $dureeGroupe)),
            'en_cours' => $enCours,
            'file_active' => $fileActive,
            'soutenances_recentes' => array_slice($soutenancesRecentes, 0, 10),
            'benchmark' => $benchmark,
        ];
    }
}
