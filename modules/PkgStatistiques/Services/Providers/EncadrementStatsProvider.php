<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Fournisseur `stats.encadrement.tuto` (Tuto en cours #ordre·slug, Live Coding N1, attente LC N2, attente Présentation).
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
        $raw = app(TacheAffectationService::class)->getEncadrementTachesActives(
            $scope->formateurId,
            $scopeFilters
        );

        $items = $raw['items'] ?? [];
        $primary = $items[0] ?? null;

        $tutoOrdre = null;
        $tutoSlug = null;
        $tutoTitre = null;
        $lcN1Running = false;
        $lcN1Ready = false;
        $lcN1Presenter = null;
        $lcN1Progression = null;
        $lcN1Seuil = null;

        if (is_array($primary)) {
            $tutoOrdre = $primary['tache_ordre'] ?? null;
            $tutoTitre = $primary['tache_titre'] ?? null;
            $tutoSlug = $primary['tuto_slug'] ?? null;
            if (!$tutoSlug && !empty($primary['tache_id'])) {
                $tRow = DB::table('taches as t')
                    ->leftJoin('chapitres as ch', 'ch.id', '=', 't.chapitre_id')
                    ->where('t.id', (int) $primary['tache_id'])
                    ->select(['t.ordre', 't.titre', 'ch.nom as ch_nom', 'ch.lien as ch_lien'])
                    ->first();
                if ($tRow) {
                    $tutoOrdre ??= $tRow->ordre !== null ? (int) $tRow->ordre : null;
                    $tutoSlug = self::extractReadableTutoSlug($tRow->ch_lien ?? null, $tRow->ch_nom ?? null, $tRow->titre ?? null);
                }
            } elseif ($tutoSlug && preg_match('/^t\d+$/i', (string) $tutoSlug) && !empty($primary['tache_id'])) {
                $tRow = DB::table('taches as t')
                    ->leftJoin('chapitres as ch', 'ch.id', '=', 't.chapitre_id')
                    ->where('t.id', (int) $primary['tache_id'])
                    ->select(['t.titre', 'ch.nom as ch_nom', 'ch.lien as ch_lien'])
                    ->first();
                if ($tRow) {
                    $tutoSlug = self::extractReadableTutoSlug($tRow->ch_lien ?? null, $tRow->ch_nom ?? null, $tRow->titre ?? null);
                }
            }
            $lcN1Running = !empty($primary['is_running']) && ($primary['mode'] ?? '') === 'live_coding_n1';
            $lcN1Ready = !empty($primary['seuil_atteint']) && ($primary['mode'] ?? '') === 'live_coding_n1';
            $lcN1Presenter = $primary['selected_apprenant_nom'] ?? null;
            $lcN1Progression = isset($primary['progression']) ? (float) $primary['progression'] : null;
            $lcN1Seuil = isset($primary['seuil']) ? (int) $primary['seuil'] : null;
        }

        $pendingLcN2 = $this->countPendingLiveCodingN2($scope->formateurId, $scopeFilters);
        $pendingPresentation = $this->countPendingPresentations($scope->formateurId, $scopeFilters);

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
                'pending_live_coding_n2_count' => $pendingLcN2,
                'pending_presentation_count' => $pendingPresentation,
                'active_count' => (int) ($raw['active_count'] ?? count($items)),
                'seuil_atteint_count' => (int) ($raw['seuil_atteint_count'] ?? 0),
            ],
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
     * Compte les réalisations N2 (Prototype / Live Coding N2) en attente de passage ou validation.
     *
     * @param  array<string, array<int, int>>  $scopeFilters
     */
    protected function countPendingLiveCodingN2(?int $formateurId, array $scopeFilters): int
    {
        if (!Schema::hasTable('realisation_taches')) {
            return 0;
        }

        $query = DB::table('realisation_taches as rt')
            ->join('taches as t', 't.id', '=', 'rt.tache_id')
            ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
            ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
            ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
            ->join('projets as p', 'p.id', '=', 'ap.projet_id')
            ->join('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
            ->join('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
            ->leftJoin('phase_evaluations as pe', 'pe.id', '=', 't.phase_evaluation_id')
            ->leftJoin('phase_projets as pp', 'pp.id', '=', 't.phase_projet_id')
            ->where('a.actif', true)
            ->whereIn('wt.code', ['READY_FOR_LIVE_CODING', 'TO_APPROVE', 'EN_EVALUATION', 'A_VALIDER_LIVE_CODING'])
            ->where(function ($q) {
                $q->where('pe.code', 'N2')
                    ->orWhere('pp.code', 'PROTOTYPE');
            });

        $this->applyScope($query, $formateurId, $scopeFilters);

        return (int) $query->distinct()->count('rt.id');
    }

    /**
     * Compte les réalisations en phase `PRESENTATION` en attente + évaluations projet `EN_VALIDATION`.
     *
     * @param  array<string, array<int, int>>  $scopeFilters
     */
    protected function countPendingPresentations(?int $formateurId, array $scopeFilters): int
    {
        $tacheCount = 0;
        if (Schema::hasTable('realisation_taches') && Schema::hasTable('phase_projets')) {
            $q1 = DB::table('realisation_taches as rt')
                ->join('taches as t', 't.id', '=', 'rt.tache_id')
                ->join('phase_projets as pp', 'pp.id', '=', 't.phase_projet_id')
                ->join('realisation_projets as rp', 'rp.id', '=', 'rt.realisation_projet_id')
                ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
                ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
                ->join('projets as p', 'p.id', '=', 'ap.projet_id')
                ->join('etat_realisation_taches as ert', 'ert.id', '=', 'rt.etat_realisation_tache_id')
                ->join('workflow_taches as wt', 'wt.id', '=', 'ert.workflow_tache_id')
                ->where('a.actif', true)
                ->where('pp.code', 'PRESENTATION')
                ->whereIn('wt.code', ['READY_FOR_LIVE_CODING', 'TO_APPROVE', 'EN_EVALUATION']);

            $this->applyScope($q1, $formateurId, $scopeFilters);
            $tacheCount = (int) $q1->distinct()->count('rt.id');
        }

        $evalCount = 0;
        if (Schema::hasTable('evaluation_realisation_projets') && Schema::hasTable('etat_evaluation_projets')) {
            $q2 = DB::table('evaluation_realisation_projets as erp')
                ->join('etat_evaluation_projets as eep', 'eep.id', '=', 'erp.etat_evaluation_projet_id')
                ->join('realisation_projets as rp', 'rp.id', '=', 'erp.realisation_projet_id')
                ->join('apprenants as a', 'a.id', '=', 'rp.apprenant_id')
                ->join('affectation_projets as ap', 'ap.id', '=', 'rp.affectation_projet_id')
                ->join('projets as p', 'p.id', '=', 'ap.projet_id')
                ->where('a.actif', true)
                ->where('eep.code', 'EN_VALIDATION');

            $this->applyScope($q2, $formateurId, $scopeFilters);
            $evalCount = (int) $q2->distinct()->count('erp.id');
        }

        return $tacheCount + $evalCount;
    }

    /**
     * Extrait un slug lisible du tutoriel depuis `chapitres.lien` (dernier segment URL),
     * sinon depuis `chapitres.nom`, sinon depuis `taches.titre` (jamais le code technique `T31.12.1.3`).
     */
    public static function extractReadableTutoSlug(?string $lien, ?string $chapitreNom, ?string $tacheTitre): ?string
    {
        if (is_string($lien) && trim($lien) !== '') {
            $path = (string) parse_url(trim($lien), PHP_URL_PATH);
            $trimmedPath = trim($path, '/');
            if ($trimmedPath !== '') {
                $lastSegment = urldecode((string) basename($trimmedPath));
                $lastSegment = preg_replace('/\.(html|htm|md|php)$/i', '', $lastSegment) ?? $lastSegment;
                $lastSegment = trim($lastSegment, '/ ');
                if ($lastSegment !== '' && !in_array(strtolower($lastSegment), ['index', 'tutos', 'tutoriels'], true)) {
                    return $lastSegment;
                }
            }
        }

        $fallbackText = trim((string) ($chapitreNom ?: $tacheTitre));
        if ($fallbackText === '') {
            return null;
        }
        $fallbackText = preg_replace('/^(tutoriel|tuto)\s*[:\-–]\s*/iu', '', $fallbackText) ?? $fallbackText;
        $slug = Str::slug($fallbackText);

        return $slug !== '' ? $slug : $fallbackText;
    }

    /**
     * @param  array<string, array<int, int>>  $scopeFilters
     */
    protected function applyScope($query, ?int $formateurId, array $scopeFilters): void
    {
        if ($formateurId !== null) {
            $query->where('p.formateur_id', $formateurId);
        }
        if (!empty($scopeFilters['groupe_ids'])) {
            $query->whereIn('ap.groupe_id', $scopeFilters['groupe_ids']);
        }
        if (!empty($scopeFilters['projet_ids'])) {
            $query->whereIn('ap.projet_id', $scopeFilters['projet_ids']);
        }
    }
}
