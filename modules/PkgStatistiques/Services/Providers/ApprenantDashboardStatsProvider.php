<?php

namespace Modules\PkgStatistiques\Services\Providers;

use Carbon\Carbon;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgApprentissage\Services\RealisationUaService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\Contracts\StatMetricProviderInterface;
use Modules\PkgStatistiques\Services\DTO\StatScope;

/**
 * Fournisseur `stats.apprenant.synthese` (Régime JIT — orchestrateur pur via Services propriétaires).
 */
class ApprenantDashboardStatsProvider implements StatMetricProviderInterface
{
    public const KEY = 'stats.apprenant.synthese';

    public function key(): string
    {
        return self::KEY;
    }

    public function regime(): StatRegimeEnum
    {
        return StatRegimeEnum::JIT;
    }

    public function ttlSeconds(): int
    {
        return 0;
    }

    public function domains(): array
    {
        return ['taches', 'presences', 'live_coding'];
    }

    public function compute(StatScope $scope): array
    {
        $apprenantId = $scope->apprenantId;
        if (!$apprenantId) {
            return ['summary' => []];
        }

        $today = $scope->dateReference ?: Carbon::today()->toDateString();

        $presence = app(PresenceService::class)->getPresenceDuJourApprenant($apprenantId, $today);
        $taches = app(RealisationTacheService::class)->getSyntheseApprenant($apprenantId, $scope->projetIds);
        $projet = app(RealisationProjetService::class)->getProjetActifResumeApprenant($apprenantId, $scope->projetIds);
        $compPct = app(RealisationUaService::class)->getCompetencesPctApprenant($apprenantId);

        $totalTaches = (int) ($taches['total_taches'] ?? 0);
        $validees = (int) ($taches['taches_validees_count'] ?? 0);
        $restantes = (int) ($taches['taches_restantes_count'] ?? 0);
        $enCours = (int) ($taches['taches_en_cours_count'] ?? 0);
        $regularInProgress = (int) ($taches['regular_in_progress_count'] ?? 0);

        $projetPct = $totalTaches > 0 ? (int) round(($validees / $totalTaches) * 100) : 0;
        $isHorsCadre = $regularInProgress > 1 || ($enCours === 0 && ($presence['presence_code'] ?? '') === 'PRESENT' && $restantes > 0);

        return [
            'summary' => [
                'presence_code' => $presence['presence_code'],
                'presence_label' => $presence['presence_label'],
                'taches_en_cours_count' => $enCours,
                'is_hors_cadre' => $isHorsCadre,
                'is_presenter_n1' => (bool) ($taches['is_presenter_n1'] ?? false),
                'pending_lc_n2_count' => (int) ($taches['pending_lc_n2_count'] ?? 0),
                'pending_presentation_count' => (int) ($taches['pending_presentation_count'] ?? 0),
                'projet_titre' => $projet['projet_titre'],
                'projet_deadline' => $projet['projet_deadline'],
                'projet_progression_pct' => $projetPct,
                'taches_restantes_count' => $restantes,
                'taches_validees_count' => $validees,
                'besoin_aide_count' => (int) ($taches['besoin_aide_count'] ?? 0),
                'revision_count' => (int) ($taches['revision_count'] ?? 0),
                'competences_pct' => $compPct,
            ],
        ];
    }

    public function hasActionsToDo(array $payload): bool
    {
        $s = $payload['summary'] ?? [];

        return ((int) ($s['besoin_aide_count'] ?? 0)) > 0
            || ((int) ($s['revision_count'] ?? 0)) > 0
            || !empty($s['is_presenter_n1']);
    }
}
