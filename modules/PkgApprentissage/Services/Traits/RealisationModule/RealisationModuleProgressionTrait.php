<?php

namespace Modules\PkgApprentissage\Services\Traits\RealisationModule;

use Modules\PkgApprentissage\Models\EtatRealisationCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationModule;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgApprentissage\Models\RealisationModule;
use Modules\PkgApprentissage\Services\RealisationCompetenceService;

trait RealisationModuleProgressionTrait
{
    /**
     * Création avec état TODO par défaut si absent.
     */
    public function create(array|object $data)
    {
        $data = (array) $data;

        if (empty($data['etat_realisation_module_id'])) {
            $data['etat_realisation_module_id'] = EtatRealisationModule::where('code', 'TODO')->value('id');
        }

        return parent::create($data);
    }

    /**
     * Crée automatiquement les réalisations des compétences du module pour l'apprenant.
     */
    protected function afterCreateRules($realisationModule, $id): void
    {
        $competences = $realisationModule->module?->competences ?? collect();
        if ($competences->isEmpty()) {
            return;
        }

        $etatTodo = EtatRealisationCompetence::where('code', 'TODO')->first();
        $realisationCompetenceService = new RealisationCompetenceService();

        foreach ($competences as $competence) {
            $exists = RealisationCompetence::where('realisation_module_id', $realisationModule->id)
                ->where('competence_id', $competence->id)
                ->where('apprenant_id', $realisationModule->apprenant_id)
                ->exists();

            if (!$exists) {
                $realisationCompetenceService->create([
                    'realisation_module_id' => $realisationModule->id,
                    'competence_id' => $competence->id,
                    'apprenant_id' => $realisationModule->apprenant_id,
                    'etat_realisation_competence_id' => $etatTodo?->id,
                ]);
            }
        }
    }

    /**
     * Récupère ou crée une réalisation de module pour un apprenant.
     */
    public function getOrCreateByApprenant(int $apprenantId, int $moduleId): RealisationModule
    {
        $realisation = $this->model
            ->where('apprenant_id', $apprenantId)
            ->where('module_id', $moduleId)
            ->first();

        if ($realisation) {
            return $realisation;
        }

        $etatId = EtatRealisationModule::where('code', 'TODO')->value('id');

        return $this->create([
            'apprenant_id' => $apprenantId,
            'module_id' => $moduleId,
            'etat_realisation_module_id' => $etatId,
            'date_debut' => now(),
        ]);
    }

    /**
     * Calcule la progression d'un module depuis ses compétences.
     */
    public function calculerProgression(RealisationModule $rm): void
    {
        $rm->load('realisationCompetences');

        $competences = $rm->realisationCompetences;
        $totalComp = $competences->count();

        if ($totalComp === 0) {
            $rm->progression_cache = 0;
            $rm->note_cache = 0;
            $rm->bareme_cache = 0;
            $rm->bareme_non_evalue_cache = 0;
            $rm->progression_ideal_cache = 0;
            $rm->pourcentage_non_valide_cache = 0;
            $rm->taux_rythme_cache = null;
            $rm->save();

            return;
        }

        $totalNote = $competences->sum(fn ($c) => $c->note_cache ?? 0);
        $totalBareme = $competences->sum(fn ($c) => $c->bareme_cache ?? 0);
        $totalBaremeNonEvalue = $competences->sum(fn ($c) => $c->bareme_non_evalue_cache ?? 0);
        $totalProgression = $competences->sum(fn ($c) => $c->progression_cache ?? 0);
        $totalProgressionIdeal = $competences->sum(fn ($c) => $c->progression_ideal_cache ?? 0);
        $totalPourcentageNonValide = $competences->sum(fn ($c) => $c->pourcentage_non_valide_cache ?? 0);

        $rm->progression_cache = round($totalProgression / $totalComp, 1);
        $rm->progression_ideal_cache = round($totalProgressionIdeal / $totalComp, 1);
        $rm->pourcentage_non_valide_cache = round($totalPourcentageNonValide / $totalComp, 1);

        $rm->note_cache = round($totalNote, 2);
        $rm->bareme_cache = round($totalBareme, 2);
        $rm->bareme_non_evalue_cache = round($totalBaremeNonEvalue, 2);

        $rm->taux_rythme_cache = $rm->progression_ideal_cache > 0
            ? round(($rm->progression_cache / $rm->progression_ideal_cache) * 100, 1)
            : null;

        $nouvelEtatCode = $this->calculerEtatDepuisCompetences($rm);
        if ($nouvelEtatCode) {
            $nouvelEtat = EtatRealisationModule::where('code', $nouvelEtatCode)->first();
            if ($nouvelEtat && $rm->etat_realisation_module_id !== $nouvelEtat->id) {
                $rm->etat_realisation_module_id = $nouvelEtat->id;
            }
        }

        $rm->dernier_update = now();
        $rm->saveQuietly();
    }

    /**
     * Détermine l'état d'un module en fonction de ses compétences.
     */
    public function calculerEtatDepuisCompetences(RealisationModule $rm): ?string
    {
        $competences = $rm->realisationCompetences()->with('etatRealisationCompetence')->get();

        if ($competences->isEmpty()) {
            return 'TODO';
        }

        $codesComp = $competences
            ->pluck('etatRealisationCompetence.code')
            ->filter()
            ->values();

        if ($codesComp->every(fn ($c) => $c === 'TODO')) {
            return 'TODO';
        }

        if ($codesComp->every(fn ($c) => $c === 'DONE')) {
            return 'DONE';
        }

        $mapping = [
            'PAUSED' => 'PAUSED',
            'IN_PROGRESS_CHAPITRE' => 'IN_PROGRESS_INTRO',
            'IN_PROGRESS_PROTOTYPE' => 'IN_PROGRESS_INTERMEDIAIRE',
            'IN_PROGRESS_PROJET' => 'IN_PROGRESS_AVANCE',
            'TODO' => 'TODO',
            'DONE' => 'DONE',
        ];

        $codesModule = $codesComp->map(fn ($codeComp) => $mapping[$codeComp] ?? null)
            ->filter()
            ->values();

        $priorites = [
            'PAUSED',
            'IN_PROGRESS_INTRO',
            'IN_PROGRESS_INTERMEDIAIRE',
            'IN_PROGRESS_AVANCE',
            'DONE',
            'TODO',
        ];

        foreach ($priorites as $code) {
            if ($codesModule->contains($code)) {
                return $code;
            }
        }

        return 'IN_PROGRESS_CHAPITRE';
    }
}
