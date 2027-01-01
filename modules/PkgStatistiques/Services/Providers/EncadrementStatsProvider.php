<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Illuminate\Support\Str;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Fournisseur `stats.encadrement.tuto` (orchestrateur pur — 100 % via `TacheAffectationService`).
 */
class EncadrementStatsProvider implements StatMetricProviderInterface
{
    public const KEY = 'stats.encadrement.tuto';

    public function key(): string
    {
        return self::KEY;
    }

    public function regime(): StatRegimeEnum
    {
        return StatRegimeEnum::CACHE_COURT;
    }

    public function ttlSeconds(): int
    {
        return 60;
    }

    public function domains(): array
    {
        return ['taches', 'live_coding'];
    }

    public function compute(StatScope $scope): array
    {
        $scopeFilters = $scope->toScopeFilters();
        $service = app(TacheAffectationService::class);
        $raw = $service->getEncadrementTachesActives($scope->formateurId, $scopeFilters);

        $items = $raw['items'] ?? [];
        $primary = is_array($items[0] ?? null) ? $items[0] : null;

        $complements = $service->getEncadrementKpiComplements($scope->formateurId, $scopeFilters, $primary);
        $tutoOrdre = $complements['tuto_ordre'];
        $tutoSlug = $complements['tuto_slug'];
        $tutoTitre = is_array($primary) ? ($primary['tache_titre'] ?? null) : null;

        $lcN1Running = is_array($primary) && !empty($primary['is_running']) && ($primary['mode'] ?? '') === 'live_coding_n1';
        $lcN1Ready = is_array($primary) && !empty($primary['seuil_atteint']) && ($primary['mode'] ?? '') === 'live_coding_n1';
        $lcN1Presenter = is_array($primary) ? ($primary['selected_apprenant_nom'] ?? null) : null;
        $lcN1Progression = (is_array($primary) && isset($primary['progression'])) ? (float) $primary['progression'] : null;
        $lcN1Seuil = (is_array($primary) && isset($primary['seuil'])) ? (int) $primary['seuil'] : null;

        $rows = [];
        foreach ($items as $lcItem) {
            $realisations = $lcItem['realisations_tache'] ?? ($lcItem['apprenants_en_cours'] ?? []);
            foreach ($realisations as $appRow) {
                $rtId = (int) ($appRow['realisation_tache_id'] ?? 0);
                if ($rtId <= 0) {
                    continue;
                }
                $etatCode = (string) ($appRow['etat_code'] ?? 'IN_PROGRESS');
                $isPresenter = !empty($appRow['is_presenter'])
                    || (!empty($lcItem['selected_realisation_tache_id']) && (int) $lcItem['selected_realisation_tache_id'] === $rtId);
                $tone = $isPresenter ? 'brand' : ($etatCode === 'PAUSED' ? 'amber' : ($etatCode === 'BESOIN_AIDE' ? 'danger' : 'info'));

                $rows[] = [
                    'id' => $rtId,
                    'entity_type' => 'realisation_tache',
                    'entity_id' => $rtId,
                    'realisation_tache_id' => $rtId,
                    'tache_affectation_id' => isset($lcItem['tache_affectation_id']) ? (int) $lcItem['tache_affectation_id'] : null,
                    'affectation_projet_id' => isset($lcItem['affectation_projet_id']) ? (int) $lcItem['affectation_projet_id'] : null,
                    'tache_id' => isset($lcItem['tache_id']) ? (int) $lcItem['tache_id'] : null,
                    'tache_ordre' => isset($lcItem['tache_ordre']) ? (int) $lcItem['tache_ordre'] : null,
                    'tache_titre' => (string) ($lcItem['tache_titre'] ?? ''),
                    'projet_titre' => (string) ($lcItem['projet_titre'] ?? ''),
                    'parcours_code' => (string) ($lcItem['parcours_code'] ?? ''),
                    'apprenant_id' => isset($appRow['apprenant_id']) ? (int) $appRow['apprenant_id'] : null,
                    'apprenant_nom' => (string) ($appRow['apprenant_nom'] ?? 'Apprenant'),
                    'formateur_id' => isset($lcItem['formateur_id']) ? (int) $lcItem['formateur_id'] : null,
                    'etat_code' => $etatCode,
                    'etat_nom' => (string) ($appRow['etat_nom'] ?? $etatCode),
                    'date_debut_label' => (string) ($appRow['date_debut_label'] ?? ''),
                    'taches_validees_projet' => (string) ($appRow['taches_validees_projet'] ?? ''),
                    'progression_competence_pct' => $appRow['progression_competence_pct'] ?? null,
                    'is_presenter' => $isPresenter,
                    'is_running' => !empty($lcItem['is_running']),
                    'mode' => (string) ($lcItem['mode'] ?? 'live_coding_n1'),
                    'priority_score' => $isPresenter ? 100 : ($etatCode === 'IN_PROGRESS' ? 70 : ($etatCode === 'BESOIN_AIDE' ? 90 : 40)),
                    'tone' => $tone,
                    'is_urgent' => $isPresenter || $etatCode === 'BESOIN_AIDE',
                ];
            }
        }

        return [
            'summary' => [
                'tuto_ordre' => $tutoOrdre,
                'tuto_slug' => $tutoSlug,
                'tuto_titre' => $tutoTitre,
                'tuto_label' => ($tutoOrdre !== null ? '#' . $tutoOrdre . ' · ' : '') . ($tutoSlug ?: ($tutoTitre ? Str::limit($tutoTitre, 26) : '—')),
                'lc_n1_running' => $lcN1Running,
                'lc_n1_ready' => $lcN1Ready,
                'lc_n1_presenter' => $lcN1Presenter,
                'lc_n1_progression' => $lcN1Progression,
                'lc_n1_seuil' => $lcN1Seuil,
                'pending_live_coding_n2_count' => $complements['pending_live_coding_n2_count'],
                'pending_presentation_count' => $complements['pending_presentation_count'],
                'active_count' => (int) ($raw['active_count'] ?? count($items)),
                'seuil_atteint_count' => (int) ($raw['seuil_atteint_count'] ?? 0),
            ],
            'rows' => $rows,
            'raw' => $raw,
        ];
    }

    public function hasActionsToDo(array $payload): bool
    {
        $summary = $payload['summary'] ?? [];

        return !empty($summary['lc_n1_running'])
            || !empty($summary['lc_n1_ready'])
            || ((int) ($summary['pending_live_coding_n2_count'] ?? 0)) > 0
            || ((int) ($summary['pending_presentation_count'] ?? 0)) > 0
            || ((int) ($summary['active_count'] ?? 0)) > 0;
    }

    /**
     * Délègue au helper canonique de `TacheAffectationService`.
     */
    public static function extractReadableTutoSlug(?string $lien, ?string $chapitreNom, ?string $tacheTitre): ?string
    {
        return TacheAffectationService::extractReadableTutoSlug($lien, $chapitreNom, $tacheTitre);
    }
}
