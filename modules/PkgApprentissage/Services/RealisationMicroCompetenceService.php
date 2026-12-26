<?php

namespace Modules\PkgApprentissage\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationUa;
use Modules\PkgApprentissage\Models\RealisationMicroCompetence;
use Modules\PkgApprentissage\Services\Base\BaseRealisationMicroCompetenceService;
use Modules\PkgApprentissage\Services\Traits\RealisationMicroCompetence\RealisationMicroCompetenceWidgetCouvertureTrait;
use Modules\PkgCompetences\Models\MicroCompetence;

/**
 * Service métier RealisationMicroCompetence — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class RealisationMicroCompetenceService extends BaseRealisationMicroCompetenceService
{
    use RealisationMicroCompetenceWidgetCouvertureTrait;

    protected array $index_with_relations = [
        'microCompetence.competence.module',
        'apprenant',
        'etatRealisationMicroCompetence.sysColor',
        'realisationCompetence',
    ];

    public function create(array|object $data)
    {
        $data = (array) $data;

        if (empty($data['etat_realisation_micro_competence_id'])) {
            $data['etat_realisation_micro_competence_id'] = EtatRealisationMicroCompetence::where('code', 'TODO')->value('id');
        }

        return parent::create($data);
    }

    public function afterCreateRules($realisationMicroCompetence, $id = null): void
    {
        if (!$realisationMicroCompetence instanceof RealisationMicroCompetence) {
            return;
        }

        $realisationUAService = new RealisationUaService();
        $etatUaId = EtatRealisationUa::where('code', 'TODO')->value('id');
        $uas = $realisationMicroCompetence->microCompetence?->uniteApprentissages ?? collect();

        foreach ($uas as $ua) {
            $exists = $realisationUAService->model
                ->where('realisation_micro_competence_id', $realisationMicroCompetence->id)
                ->where('unite_apprentissage_id', $ua->id)
                ->exists();

            if (!$exists) {
                $realisationUAService->create([
                    'realisation_micro_competence_id' => $realisationMicroCompetence->id,
                    'unite_apprentissage_id' => $ua->id,
                    'etat_realisation_ua_id' => $etatUaId,
                ]);
            }
        }
    }

    public function afterUpdateRules($rmc, $id = null): void
    {
        if ($rmc instanceof RealisationMicroCompetence) {
            $this->calculerProgression($rmc);
        }
    }

    public function calculerProgression(RealisationMicroCompetence $rmc): void
    {
        $rmc->load('realisationUas');

        $uas = $rmc->realisationUas;
        $totalUa = $uas->count();

        if ($totalUa === 0) {
            $rmc->progression_cache = 0;
            $rmc->note_cache = 0;
            $rmc->bareme_cache = 0;
            $rmc->bareme_non_evalue_cache = 0;
            $rmc->progression_ideal_cache = 0;
            $rmc->pourcentage_non_valide_cache = 0;
            $rmc->taux_rythme_cache = null;
            $rmc->save();

            return;
        }

        $totalNote = $uas->sum(fn ($ua) => $ua->note_cache ?? 0);
        $totalBareme = $uas->sum(fn ($ua) => $ua->bareme_cache ?? 0);
        $totalBaremeNonEvalue = $uas->sum(fn ($ua) => $ua->bareme_non_evalue_cache ?? 0);
        $totalProgression = $uas->sum(fn ($ua) => $ua->progression_cache ?? 0);
        $totalProgressionIdeal = $uas->sum(fn ($ua) => $ua->progression_ideal_cache ?? 0);
        $totalPourcentageNonValide = $uas->sum(fn ($ua) => $ua->pourcentage_non_valide_cache ?? 0);

        $rmc->progression_cache = round($totalProgression / $totalUa, 1);
        $rmc->progression_ideal_cache = round($totalProgressionIdeal / $totalUa, 1);
        $rmc->pourcentage_non_valide_cache = round($totalPourcentageNonValide / $totalUa, 1);

        $rmc->note_cache = round($totalNote, 2);
        $rmc->bareme_cache = round($totalBareme, 2);
        $rmc->bareme_non_evalue_cache = round($totalBaremeNonEvalue, 2);

        $rmc->taux_rythme_cache = $rmc->progression_ideal_cache > 0
            ? round(($rmc->progression_cache / $rmc->progression_ideal_cache) * 100, 1)
            : null;

        $nouvelEtatCode = $this->calculerEtatDepuisUas($rmc);
        if ($nouvelEtatCode) {
            $nouvelEtat = EtatRealisationMicroCompetence::where('code', $nouvelEtatCode)->first();
            if ($nouvelEtat && $rmc->etat_realisation_micro_competence_id !== $nouvelEtat->id) {
                $rmc->etat_realisation_micro_competence_id = $nouvelEtat->id;
            }
        }

        $rmc->dernier_update = now();
        $rmc->saveQuietly();

        (new RealisationCompetenceService())->calculerProgression($rmc->realisationCompetence);
    }

    public function calculerEtatDepuisUas(RealisationMicroCompetence $rmc): ?string
    {
        $uas = $rmc->realisationUas()->with('etatRealisationUa')->get();

        if ($uas->isEmpty()) {
            return 'TODO';
        }

        $codes = $uas->pluck('etatRealisationUa.code')->filter()->values();

        if ($codes->every(fn ($c) => $c === 'TODO')) {
            return 'TODO';
        }

        if ($codes->every(fn ($c) => $c === 'DONE')) {
            return 'DONE';
        }

        foreach (['IN_PROGRESS_CHAPITRE', 'IN_PROGRESS_PROTOTYPE', 'IN_PROGRESS_PROJET'] as $etat) {
            if ($codes->contains($etat)) {
                return $etat;
            }
        }

        return 'IN_PROGRESS_CHAPITRE';
    }

    public function getOrCreateApprenant(int $apprenantId, int $microCompetenceId): RealisationMicroCompetence
    {
        $rmc = $this->model
            ->where('micro_competence_id', $microCompetenceId)
            ->where('apprenant_id', $apprenantId)
            ->first();

        if ($rmc) {
            return $rmc;
        }

        $microCompetence = MicroCompetence::with('competence')->findOrFail($microCompetenceId);
        $competence = $microCompetence->competence;

        if (!$competence?->id) {
            throw new \RuntimeException("Impossible de déterminer la compétence liée à la micro-compétence #{$microCompetenceId}");
        }

        $realisationCompetence = (new RealisationCompetenceService())->getOrCreateApprenant($apprenantId, $competence->id);

        return $this->create([
            'realisation_competence_id' => $realisationCompetence->id,
            'micro_competence_id' => $microCompetenceId,
            'apprenant_id' => $apprenantId,
        ]);
    }

    public function serializeItem(Model $item): array
    {
        $item->loadMissing(['microCompetence.competence.module', 'apprenant', 'etatRealisationMicroCompetence.sysColor']);
        $data = parent::serializeItem($item);

        return array_merge($data, [
            'micro_label' => (string) ($item->microCompetence ?? '—'),
            'competence_label' => (string) ($item->microCompetence?->competence ?? ''),
            'module_label' => (string) ($item->microCompetence?->competence?->module ?? ''),
            'apprenant_label' => (string) ($item->apprenant ?? '—'),
            'lecture_pedagogique' => $item->lecture_pedagogique,
            'etat_nom' => $item->etatRealisationMicroCompetence?->nom ?? '—',
            'etat_color' => $item->etatRealisationMicroCompetence?->sysColor?->hex ?? '#6c757d',
            'bareme_cache_num' => (float) ($item->bareme_cache ?? 0),
            'dernier_update_human' => $item->dernier_update
                ? Carbon::parse($item->dernier_update)->diffForHumans()
                : null,
        ]);
    }
}
