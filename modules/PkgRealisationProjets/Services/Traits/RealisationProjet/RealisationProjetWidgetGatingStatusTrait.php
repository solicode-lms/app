<?php

namespace Modules\PkgRealisationProjets\Services\Traits\RealisationProjet;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;

trait RealisationProjetWidgetGatingStatusTrait
{
    /**
     * @param array<string, mixed> $scope
     */
    protected function shouldRestrictGatingToSessions(array $scope): bool
    {
        if (!empty($scope['projet_id']) || !empty($scope['projet_ids'])) {
            return false;
        }

        return ($scope['filter_type'] ?? 'sessions') === 'sessions';
    }

    /**
     * Précharge en 1 requête SQL la tâche Prototype (`N2`) par `realisation_projet_id`.
     *
     * @param array<int, int> $rpIds
     * @return array<int, array{prototype_titre: string, wf_code: ?string, is_rattrapage: bool, updated_at: mixed}>
     */
    protected function preloadPrototypeRowsByRpIds(array $rpIds): array
    {
        if (empty($rpIds) || !Schema::hasTable('realisation_taches')) {
            return [];
        }

        $codeExpr = Schema::hasColumn('etat_realisation_taches', 'workflow_code')
            ? 'COALESCE(ert.workflow_code, wt.code)'
            : 'wt.code';
        $rattrapageExpr = Schema::hasColumn('realisation_taches', 'is_rattrapage')
            ? 'rt.is_rattrapage as is_rattrapage'
            : '0 as is_rattrapage';

        $rows = DB::table('realisation_taches as rt')
            ->join('taches as t', 't.id', '=', 'rt.tache_id')
            ->join('phase_evaluations as pe', 'pe.id', '=', 't.phase_evaluation_id')
            ->leftJoin('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->leftJoin('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->whereIn('rt.realisation_projet_id', $rpIds)
            ->where('pe.code', 'N2')
            ->orderBy('rt.id', 'asc')
            ->get([
                'rt.realisation_projet_id',
                't.titre as prototype_titre',
                DB::raw("{$codeExpr} as wf_code"),
                DB::raw($rattrapageExpr),
                'rt.updated_at',
            ]);

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->realisation_projet_id] = [
                'prototype_titre' => (string) ($row->prototype_titre ?? __('Prototype Live Coding')),
                'wf_code' => $row->wf_code !== null ? (string) $row->wf_code : null,
                'is_rattrapage' => (bool) $row->is_rattrapage,
                'updated_at' => $row->updated_at,
            ];
        }

        return $map;
    }

    /**
     * Repli strictement filtré sur `phase_evaluations.code = 'N2'` depuis `live_codings`.
     *
     * @param array<int, int> $unsettledRpIds
     * @return array<int, array{premier_essai: bool, date_validation: mixed, tentatives: int}>
     */
    protected function preloadGatingFallbackFromLiveCodings(array $unsettledRpIds): array
    {
        if (empty($unsettledRpIds) || !Schema::hasTable('live_codings')) {
            return [];
        }

        $rows = DB::table('live_codings as lc')
            ->join('realisation_taches as rt', 'rt.id', '=', 'lc.realisation_tache_id')
            ->join('taches as t', 't.id', '=', 'rt.tache_id')
            ->join('phase_evaluations as pe', 'pe.id', '=', 't.phase_evaluation_id')
            ->whereIn('rt.realisation_projet_id', $unsettledRpIds)
            ->where('pe.code', 'N2')
            ->orderBy('lc.date_passage', 'asc')
            ->orderBy('lc.id', 'asc')
            ->get(['rt.realisation_projet_id', 'lc.est_valide', 'lc.date_passage']);

        $grouped = [];
        foreach ($rows as $row) {
            $rpId = (int) $row->realisation_projet_id;
            $grouped[$rpId] ??= ['premier_essai' => (bool) $row->est_valide, 'date_validation' => null, 'tentatives' => 0];
            $grouped[$rpId]['tentatives']++;
            if ((bool) $row->est_valide && $grouped[$rpId]['date_validation'] === null) {
                $grouped[$rpId]['date_validation'] = $row->date_passage;
            }
        }

        return $grouped;
    }

    /**
     * Précharge le statut réel de suivi d'accompagnement (`suivi_accompagnements`) sur les tâches `N2`.
     *
     * @param array<int, int> $rpIds
     * @return array<int, array{status: string, label: string, tone: string}>
     */
    protected function preloadPrototypeSuiviAccompagnementByRpIds(array $rpIds): array
    {
        if (empty($rpIds)) {
            return [];
        }

        $table = Schema::hasTable('suivi_accompagnements')
            ? 'suivi_accompagnements'
            : (Schema::hasTable('remediations') ? 'remediations' : null);
        if ($table === null) {
            return [];
        }

        $doneCol = Schema::hasColumn($table, 'est_traite') ? 'est_traite' : 'est_resolu';
        $rows = DB::table("{$table} as s")
            ->join('realisation_taches as rt', 'rt.id', '=', 's.realisation_tache_id')
            ->join('taches as t', 't.id', '=', 'rt.tache_id')
            ->join('phase_evaluations as pe', 'pe.id', '=', 't.phase_evaluation_id')
            ->whereIn('rt.realisation_projet_id', $rpIds)
            ->where('pe.code', 'N2')
            ->get(['rt.realisation_projet_id', DB::raw("s.{$doneCol} as est_traite")]);

        $map = [];
        foreach ($rows as $row) {
            $rpId = (int) $row->realisation_projet_id;
            if (!(bool) $row->est_traite) {
                $map[$rpId] = ['status' => 'a_accompagner', 'label' => __('À accompagner'), 'tone' => 'danger'];
            } elseif (!isset($map[$rpId])) {
                $map[$rpId] = ['status' => 'accompagne', 'label' => __('Accompagné'), 'tone' => 'success'];
            }
        }

        return $map;
    }

    /**
     * @return array<string, mixed>
     */
    protected function makeGatingStatus(
        string $bucket,
        string $statutLabel,
        string $tone,
        string $accesLabel,
        bool $isRattrapage = false,
        bool $noteEnAttente = false,
        int $tentatives = 0,
        mixed $dateValidation = null
    ): array {
        return [
            'bucket' => $bucket,
            'is_rattrapage' => $isRattrapage,
            'note_en_attente' => $noteEnAttente,
            'tentatives' => $tentatives,
            'date_validation' => $dateValidation,
            'statut_label' => $statutLabel,
            'statut_tone' => $tone,
            'acces_projet' => $accesLabel,
            'acces_tone' => $tone,
        ];
    }

    /**
     * Classe de façon déterministe une réalisation Prototype (`N2`) via `WorkflowTacheEnum` + `is_rattrapage`.
     *
     * @param array<string, mixed>|null $protoRow
     * @param array<int, array{premier_essai: bool, date_validation: mixed, tentatives: int}> $fallbackByRpId
     * @return array<string, mixed>
     */
    protected function resolveGatingRowStatus(object $rp, ?array $protoRow = null, array $fallbackByRpId = []): array
    {
        $rpId = (int) ($rp->id ?? 0);
        $wfEnum = WorkflowTacheEnum::fromCode($protoRow['wf_code'] ?? null);
        $isRattrapage = (bool) ($protoRow['is_rattrapage'] ?? false);
        $dateValidation = $rp->cache_date_validation_prototype ?? null;
        $tentatives = (int) ($rp->cache_nombre_tentatives_prototype ?? 0);
        $cachePremierEssai = $rp->cache_est_valide_prototype_premier_essai === null
            ? null
            : (bool) $rp->cache_est_valide_prototype_premier_essai;

        if ($wfEnum !== null) {
            if ($wfEnum->isValidated()) {
                $noteEnAttente = $wfEnum === WorkflowTacheEnum::VALIDE_INTERMEDIAIRE;
                $viaRattrapage = $isRattrapage || ($cachePremierEssai === false);
                $effectiveDate = $dateValidation ?? ($protoRow['updated_at'] ?? null);

                return !$viaRattrapage
                    ? $this->makeGatingStatus('valide_1er', __('Validé (1er essai)'), 'success', $noteEnAttente ? __('Débloqué (note en attente)') : __('Débloqué'), false, $noteEnAttente, 1, $effectiveDate)
                    : $this->makeGatingStatus('valide_rattrapage', __('Validé (après rattrapage)'), 'info', $noteEnAttente ? __('Débloqué (note en attente)') : __('Débloqué (rattrapage)'), true, $noteEnAttente, max(2, $tentatives), $effectiveDate);
            }

            if ($wfEnum === WorkflowTacheEnum::EN_RATTRAPAGE || ($isRattrapage && $wfEnum !== WorkflowTacheEnum::NOT_VALIDATED)) {
                $label = $wfEnum === WorkflowTacheEnum::READY_FOR_LIVE_CODING ? __('En rattrapage (prêt Live Coding)') : __('En rattrapage');

                return $this->makeGatingStatus('en_rattrapage', $label, 'warning', __('Rattrapage en cours'), true, false, max(1, $tentatives));
            }

            if ($wfEnum === WorkflowTacheEnum::NOT_VALIDATED) {
                return $this->makeGatingStatus(
                    'non_valide',
                    $isRattrapage ? __('Échec définitif (rattrapage)') : __('Non validé'),
                    'danger',
                    $isRattrapage ? __('Non validé (rattrapage)') : __('À repasser'),
                    $isRattrapage,
                    false,
                    max($isRattrapage ? 2 : 1, $tentatives)
                );
            }

            return $this->makeGatingStatus('non_evalue', __('Non évalué'), 'neutral', __('En attente de soutenance'));
        }

        $premierEssai = $cachePremierEssai;
        if ($premierEssai === null && isset($fallbackByRpId[$rpId])) {
            $fb = $fallbackByRpId[$rpId];
            $premierEssai = $fb['premier_essai'];
            $dateValidation = $fb['date_validation'];
            $tentatives = max($tentatives, $fb['tentatives']);
        }

        if ($premierEssai === true) {
            return $this->makeGatingStatus('valide_1er', __('Validé (1er essai)'), 'success', __('Débloqué'), false, false, 1, $dateValidation);
        }
        if ($premierEssai === false && $dateValidation !== null) {
            return $this->makeGatingStatus('valide_rattrapage', __('Validé (après rattrapage)'), 'info', __('Débloqué (rattrapage)'), true, false, max(2, $tentatives), $dateValidation);
        }
        if ($premierEssai === false) {
            return $this->makeGatingStatus('non_valide', __('Non validé'), 'danger', __('À repasser'), false, false, max(1, $tentatives));
        }

        return $this->makeGatingStatus('non_evalue', __('Non évalué'), 'neutral', __('En attente de soutenance'));
    }
}
