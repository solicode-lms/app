<?php

namespace Modules\PkgApprentissage\Services;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Modules\PkgApprentissage\Models\EtatRealisationCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgApprentissage\Models\RealisationMicroCompetence;
use Modules\PkgApprentissage\Services\Base\BaseRealisationCompetenceService;
use Modules\PkgCompetences\Models\Competence;

/**
 * Service métier RealisationCompetence — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class RealisationCompetenceService extends BaseRealisationCompetenceService
{
    protected array $index_with_relations = [
        'competence.module',
        'realisationModule',
        'apprenant',
        'etatRealisationCompetence.sysColor',
    ];

    public function create(array|object $data)
    {
        $data = (array) $data;

        if (empty($data['etat_realisation_competence_id'])) {
            $data['etat_realisation_competence_id'] = EtatRealisationCompetence::where('code', 'TODO')->value('id');
        }

        return parent::create($data);
    }

    protected function afterCreateRules($realisationCompetence, $id): void
    {
        $microCompetences = $realisationCompetence->competence?->microCompetences ?? collect();
        if ($microCompetences->isEmpty()) {
            return;
        }

        $etatTodoMicro = EtatRealisationMicroCompetence::where('code', 'TODO')->first();
        $realisationMicroService = new RealisationMicroCompetenceService();

        foreach ($microCompetences as $micro) {
            $exists = RealisationMicroCompetence::where('realisation_competence_id', $realisationCompetence->id)
                ->where('micro_competence_id', $micro->id)
                ->where('apprenant_id', $realisationCompetence->apprenant_id)
                ->exists();

            if (!$exists) {
                $realisationMicroService->create([
                    'realisation_competence_id' => $realisationCompetence->id,
                    'micro_competence_id' => $micro->id,
                    'apprenant_id' => $realisationCompetence->apprenant_id,
                    'etat_realisation_micro_competence_id' => $etatTodoMicro?->id,
                ]);
            }
        }
    }

    public function calculerProgression(RealisationCompetence $rc): void
    {
        $rc->load('realisationMicroCompetences');

        $rmcs = $rc->realisationMicroCompetences;
        $totalRmc = $rmcs->count();

        if ($totalRmc === 0) {
            $rc->progression_cache = 0;
            $rc->note_cache = 0;
            $rc->bareme_cache = 0;
            $rc->bareme_non_evalue_cache = 0;
            $rc->progression_ideal_cache = 0;
            $rc->pourcentage_non_valide_cache = 0;
            $rc->taux_rythme_cache = null;
            $rc->save();

            return;
        }

        $totalNote = $rmcs->sum(fn ($rmc) => $rmc->note_cache ?? 0);
        $totalBareme = $rmcs->sum(fn ($rmc) => $rmc->bareme_cache ?? 0);
        $totalBaremeNonEvalue = $rmcs->sum(fn ($rmc) => $rmc->bareme_non_evalue_cache ?? 0);
        $totalProgression = $rmcs->sum(fn ($rmc) => $rmc->progression_cache ?? 0);
        $totalProgressionIdeal = $rmcs->sum(fn ($rmc) => $rmc->progression_ideal_cache ?? 0);
        $totalPourcentageNonValide = $rmcs->sum(fn ($rmc) => $rmc->pourcentage_non_valide_cache ?? 0);

        $rc->progression_cache = round($totalProgression / $totalRmc, 1);
        $rc->progression_ideal_cache = round($totalProgressionIdeal / $totalRmc, 1);
        $rc->pourcentage_non_valide_cache = round($totalPourcentageNonValide / $totalRmc, 1);

        $rc->note_cache = round($totalNote, 2);
        $rc->bareme_cache = round($totalBareme, 2);
        $rc->bareme_non_evalue_cache = round($totalBaremeNonEvalue, 2);

        $rc->taux_rythme_cache = $rc->progression_ideal_cache > 0
            ? round(($rc->progression_cache / $rc->progression_ideal_cache) * 100, 1)
            : null;

        $nouvelEtatCode = $this->calculerEtatDepuisMicroCompetences($rc);
        if ($nouvelEtatCode) {
            $nouvelEtat = EtatRealisationCompetence::where('code', $nouvelEtatCode)->first();
            if ($nouvelEtat && $rc->etat_realisation_competence_id !== $nouvelEtat->id) {
                $rc->etat_realisation_competence_id = $nouvelEtat->id;
            }
        }

        $rc->dernier_update = now();
        $rc->saveQuietly();

        if ($rc->competence && $rc->competence->module) {
            $realisationModuleService = new RealisationModuleService();
            $realisationModule = $realisationModuleService->getOrCreateByApprenant(
                $rc->apprenant_id,
                $rc->competence->module_id
            );
            $realisationModuleService->calculerProgression($realisationModule);
        }
    }

    public function calculerEtatDepuisMicroCompetences(RealisationCompetence $rc): ?string
    {
        $microCompetences = $rc->realisationMicroCompetences;

        if ($microCompetences->isEmpty()) {
            return 'TODO';
        }

        $codesMicro = $microCompetences
            ->load('etatRealisationMicroCompetence')
            ->pluck('etatRealisationMicroCompetence.code')
            ->filter()
            ->unique()
            ->toArray();

        $priorites = [
            'PAUSED',
            'BLOCKED',
            'IN_PROGRESS_CHAPITRE',
            'IN_PROGRESS_PROTOTYPE',
            'IN_PROGRESS_PROJET',
            'TODO',
            'DONE',
        ];

        foreach ($priorites as $code) {
            if (in_array($code, $codesMicro, true)) {
                return $code;
            }
        }

        return 'TODO';
    }

    public function getOrCreateApprenant(int $apprenantId, int $competenceId): RealisationCompetence
    {
        $rc = $this->model
            ->where('competence_id', $competenceId)
            ->where('apprenant_id', $apprenantId)
            ->first();

        if ($rc) {
            return $rc;
        }

        $competence = Competence::findOrFail($competenceId);
        $moduleId = $competence->module_id ?? null;

        if (!$moduleId) {
            throw new \RuntimeException("Impossible de déterminer le module lié à la compétence #{$competenceId}");
        }

        $realisationModule = (new RealisationModuleService())->getOrCreateByApprenant($apprenantId, $moduleId);

        $rc = $this->model
            ->where('competence_id', $competenceId)
            ->where('apprenant_id', $apprenantId)
            ->first();

        if (!$rc) {
            $rc = $this->create([
                'competence_id' => $competenceId,
                'apprenant_id' => $apprenantId,
                'realisation_module_id' => $realisationModule->id,
            ]);
        }

        return $rc;
    }

    public function serializeItem(Model $item): array
    {
        $item->loadMissing(['competence.module', 'apprenant', 'etatRealisationCompetence.sysColor']);
        $data = parent::serializeItem($item);

        return array_merge($data, [
            'competence_label' => (string) ($item->competence ?? '—'),
            'module_label' => (string) ($item->competence?->module ?? ''),
            'apprenant_label' => (string) ($item->apprenant ?? '—'),
            'lecture_pedagogique' => $item->lecture_pedagogique,
            'etat_nom' => $item->etatRealisationCompetence?->nom ?? '—',
            'etat_color' => $item->etatRealisationCompetence?->sysColor?->hex ?? '#6c757d',
            'bareme_cache_num' => (float) ($item->bareme_cache ?? 0),
            'dernier_update_human' => $item->dernier_update
                ? Carbon::parse($item->dernier_update)->diffForHumans()
                : null,
        ]);
    }
}
