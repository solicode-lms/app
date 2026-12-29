<?php

namespace Modules\PkgRealisationProjets\Services\Traits\RealisationProjet;

use Illuminate\Support\Facades\DB;

trait RealisationProjetWidgetGatingStatusTrait
{
    /**
     * Alignement cohérent de sessionsOnly entre le KPI carte et la page de détail.
     *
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
     * Précharge un fallback depuis `live_codings` pour les réalisations dont le cache est nul.
     *
     * @param array<int, int> $unsettledRpIds
     * @return array<int, array{premier_essai: bool, date_validation: mixed, tentatives: int}>
     */
    protected function preloadGatingFallbackFromLiveCodings(array $unsettledRpIds): array
    {
        if (empty($unsettledRpIds)) {
            return [];
        }

        $rows = DB::table('live_codings as lc')
            ->join('realisation_taches as rt', 'rt.id', '=', 'lc.realisation_tache_id')
            ->whereIn('rt.realisation_projet_id', $unsettledRpIds)
            ->orderBy('lc.date_passage', 'asc')
            ->orderBy('lc.id', 'asc')
            ->get(['rt.realisation_projet_id', 'lc.est_valide', 'lc.date_passage']);

        $grouped = [];
        foreach ($rows as $row) {
            $rpId = (int) $row->realisation_projet_id;
            if (!isset($grouped[$rpId])) {
                $grouped[$rpId] = [
                    'premier_essai' => (bool) $row->est_valide,
                    'date_validation' => null,
                    'tentatives' => 0,
                ];
            }
            $grouped[$rpId]['tentatives']++;
            if ((bool) $row->est_valide && $grouped[$rpId]['date_validation'] === null) {
                $grouped[$rpId]['date_validation'] = $row->date_passage;
            }
        }

        return $grouped;
    }

    /**
     * Normalise le statut de validation Prototype (1er essai, remédiation, non évalué).
     *
     * @param object $rp
     * @param array<int, array{premier_essai: bool, date_validation: mixed, tentatives: int}> $fallbackByRpId
     * @return array<string, mixed>
     */
    protected function resolveGatingRowStatus(object $rp, array $fallbackByRpId = []): array
    {
        $rpId = (int) ($rp->id ?? 0);
        $premierEssai = $rp->cache_est_valide_prototype_premier_essai === null
            ? null
            : (bool) $rp->cache_est_valide_prototype_premier_essai;
        $dateValidation = $rp->cache_date_validation_prototype ?? null;
        $tentatives = (int) ($rp->cache_nombre_tentatives_prototype ?? 0);

        if ($premierEssai === null && isset($fallbackByRpId[$rpId])) {
            $fb = $fallbackByRpId[$rpId];
            $premierEssai = $fb['premier_essai'];
            $dateValidation = $fb['date_validation'];
            $tentatives = max($tentatives, $fb['tentatives']);
        }

        if ($premierEssai === true) {
            return [
                'bucket' => 'valide_1er',
                'tentatives' => max(1, $tentatives),
                'date_validation' => $dateValidation,
                'statut_label' => __('Validé (1er essai)'),
                'statut_tone' => 'success',
                'acces_projet' => __('Débloqué'),
                'acces_tone' => 'success',
            ];
        }

        if ($premierEssai === false && $dateValidation !== null) {
            return [
                'bucket' => 'valide_remediation',
                'tentatives' => max(1, $tentatives),
                'date_validation' => $dateValidation,
                'statut_label' => __('Validé (après remédiation)'),
                'statut_tone' => 'info',
                'acces_projet' => __('Débloqué (rattrapage)'),
                'acces_tone' => 'info',
            ];
        }

        if ($premierEssai === false) {
            return [
                'bucket' => 'en_remediation',
                'tentatives' => max(1, $tentatives),
                'date_validation' => null,
                'statut_label' => __('En remédiation'),
                'statut_tone' => 'warning',
                'acces_projet' => __('Verrouillé'),
                'acces_tone' => 'warning',
            ];
        }

        return [
            'bucket' => 'non_evalue',
            'tentatives' => $tentatives,
            'date_validation' => null,
            'statut_label' => __('Non évalué'),
            'statut_tone' => 'neutral',
            'acces_projet' => __('En attente de soutenance'),
            'acces_tone' => 'neutral',
        ];
    }
}
