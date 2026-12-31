<?php

namespace Modules\PkgApprentissage\Services;

use Illuminate\Database\Eloquent\Model;
use Modules\Core\App\Manager\JobManager;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgApprentissage\Models\EtatRealisationChapitre;
use Modules\PkgApprentissage\Models\RealisationChapitre;
use Modules\PkgApprentissage\Services\Base\BaseRealisationChapitreService;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\EtatRealisationTacheService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Service métier RealisationChapitre — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class RealisationChapitreService extends BaseRealisationChapitreService
{
    protected array $index_with_relations = [
        'chapitre',
        'etatRealisationChapitre.sysColor',
        'realisationUa.uniteApprentissage',
        'realisationUa.realisationMicroCompetence.microCompetence',
        'realisationTache.realisationProjet.affectationProjet.projet',
    ];

    /**
     * Filtres stateless sans chargement massif de RealisationTache (mémoire <= 128M).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $microCompetences = (new MicroCompetenceService())->allForSelect();
        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgCompetences::microCompetence.plural'),
            'Chapitre.UniteApprentissage.Micro_competence_id',
            MicroCompetence::class,
            'id',
            'id',
            $microCompetences,
            "[name='chapitre_id']",
            route('chapitres.getData'),
            'uniteApprentissage.micro_competence_id'
        );

        $chapitres = (new ChapitreService())->allForSelect();
        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCompetences::chapitre.plural'),
            'chapitre_id',
            Chapitre::class,
            'code',
            $chapitres
        );

        $etats = EtatRealisationChapitre::orderBy('ordre')->get(['id', 'nom']);
        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprentissage::etatRealisationChapitre.plural'),
            'etat_realisation_chapitre_id',
            EtatRealisationChapitre::class,
            'nom',
            $etats
        );

        $groupes = (new GroupeService())->allForSelect();
        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgApprenants::groupe.plural'),
            'RealisationUa.RealisationMicroCompetence.Apprenant.Groupes.Id',
            Groupe::class,
            'id',
            'id',
            $groupes,
            "[name='RealisationUa.RealisationMicroCompetence.Apprenant_id']",
            route('apprenants.getData'),
            'Groupes.Id'
        );

        $apprenants = Apprenant::orderBy('nom')->get(['id', 'nom', 'prenom', 'matricule']);
        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgApprenants::apprenant.plural'),
            'RealisationUa.RealisationMicroCompetence.Apprenant_id',
            Apprenant::class,
            'id',
            'id',
            $apprenants
        );
    }

    public function isChapitreAlreadyDone(int $chapitreId, int $realisationUaId): bool
    {
        return RealisationChapitre::where('chapitre_id', $chapitreId)
            ->where('realisation_ua_id', $realisationUaId)
            ->whereHas('etatRealisationChapitre', fn ($q) => $q->where('code', 'DONE'))
            ->exists();
    }

    public function checkAllLearnersValidatedChapter(int $projectId, int $chapitreId): bool
    {
        $apprenantsIds = app(\Modules\PkgRealisationProjets\Services\AffectationProjetService::class)
            ->getApprenantsIdsByProjet($projectId);

        if ($apprenantsIds->isEmpty()) {
            return false;
        }

        $validatedLearners = RealisationChapitre::where('chapitre_id', $chapitreId)
            ->whereHas('etatRealisationChapitre', fn ($q) => $q->where('code', 'DONE'))
            ->join('realisation_uas', 'realisation_chapitres.realisation_ua_id', '=', 'realisation_uas.id')
            ->join('realisation_micro_competences', 'realisation_uas.realisation_micro_competence_id', '=', 'realisation_micro_competences.id')
            ->whereIn('realisation_micro_competences.apprenant_id', $apprenantsIds)
            ->distinct('realisation_micro_competences.apprenant_id')
            ->count('realisation_micro_competences.apprenant_id');

        return $validatedLearners >= $apprenantsIds->count();
    }

    public function updatedObserverJob(int $id, string $token): void
    {
        $jobManager = new JobManager($token);
        $realisationChapitre = $this->find($id);

        if (!$realisationChapitre) {
            return;
        }

        if ($jobManager->isDirty('etat_realisation_chapitre_id')) {
            if ($realisationChapitre->realisationTache) {
                $jobManager->setLabel('Mise à jour état tâche depuis chapitre');
                $this->modifierEtatRealisationTache($realisationChapitre);
                $jobManager->tick();
            } else {
                $jobManager->setLabel('Calcul progression UA depuis chapitre');
                (new RealisationUaService())->calculerProgression($realisationChapitre->realisationUa);
                $jobManager->tick();
            }
        }
    }

    public function calculerProgressionDepuisRealisationChapitresIds($realisationChapitresIds): void
    {
        $realisationChapitresIds = collect($realisationChapitresIds)->filter()->unique();
        if ($realisationChapitresIds->isEmpty()) {
            return;
        }

        $realisationChapitres = $this->newQuery()
            ->whereIn('id', $realisationChapitresIds)
            ->with(['realisationTache', 'realisationUa'])
            ->get();

        foreach ($realisationChapitres as $realisationChapitre) {
            $realisationTache = $realisationChapitre->realisationTache;
            if ($realisationTache) {
                $etatChapitre = $this->mapEtatTacheToEtatChapitre($realisationTache->etat_realisation_tache_id);
                if ($etatChapitre && $realisationChapitre->etat_realisation_chapitre_id !== $etatChapitre->id) {
                    $realisationChapitre->etat_realisation_chapitre_id = $etatChapitre->id;
                    $realisationChapitre->saveQuietly();
                }
            }

            if ($realisationChapitre->realisationUa) {
                (new RealisationUaService())->calculerProgression($realisationChapitre->realisationUa);
            }
        }
    }

    public function calculerProgression($realisationTache): void
    {
        if ($realisationTache->realisationChapitres->isEmpty()) {
            return;
        }

        foreach ($realisationTache->realisationChapitres as $realisationChapitre) {
            $etatChapitre = $this->mapEtatTacheToEtatChapitre($realisationTache->etat_realisation_tache_id);
            if ($etatChapitre && $realisationChapitre->etat_realisation_chapitre_id !== $etatChapitre->id) {
                $realisationChapitre->etat_realisation_chapitre_id = $etatChapitre->id;
                $realisationChapitre->saveQuietly();
            }

            (new RealisationUaService())->calculerProgression($realisationChapitre->realisationUa);
        }
    }

    private function modifierEtatRealisationTache($realisationChapitre): void
    {
        if (!$realisationChapitre->realisation_tache_id) {
            return;
        }

        $realisationTache = RealisationTache::find($realisationChapitre->realisation_tache_id);
        if (!$realisationTache) {
            return;
        }

        $formateurId = $realisationTache->realisationProjet?->affectationProjet?->projet?->formateur_id;
        $etatTache = $this->mapEtatChapitreToEtatTache($realisationChapitre->etat_realisation_chapitre_id, $formateurId);
        if ($etatTache && $realisationTache->etat_realisation_tache_id != $etatTache->id) {
            (new RealisationTacheService())->update($realisationTache->id, [
                'etat_realisation_tache_id' => $etatTache->id,
            ]);
        }
    }

    private function mapEtatChapitreToEtatTache(int $etatChapitreId, int $formateurId = null)
    {
        $etatChapitre = EtatRealisationChapitre::find($etatChapitreId);
        if (!$etatChapitre) {
            return null;
        }

        $mapping = [
            'TODO' => WorkflowTacheEnum::TODO->value,
            'IN_PROGRESS' => WorkflowTacheEnum::IN_PROGRESS->value,
            'PAUSED' => WorkflowTacheEnum::PAUSED->value,
            'READY_FOR_LIVE_CODING' => WorkflowTacheEnum::READY_FOR_LIVE_CODING->value,
            'IN_LIVE_CODING' => WorkflowTacheEnum::IN_LIVE_CODING->value,
            'TO_APPROVE' => WorkflowTacheEnum::TO_APPROVE->value,
            'DONE' => WorkflowTacheEnum::APPROVED->value,
        ];

        $codeTache = $mapping[$etatChapitre->code] ?? null;
        if (!$codeTache) {
            return null;
        }

        return (new EtatRealisationTacheService())->findByFormateurIdAndWorkflowCode($formateurId, $codeTache);
    }

    private function mapEtatTacheToEtatChapitre(int $etatTacheId)
    {
        $etatTache = EtatRealisationTache::with('workflowTache')->find($etatTacheId);
        if (!$etatTache || !$etatTache->workflowTache) {
            return null;
        }

        $mapping = [
            WorkflowTacheEnum::TODO->value => 'TODO',
            WorkflowTacheEnum::IN_PROGRESS->value => 'IN_PROGRESS',
            WorkflowTacheEnum::PAUSED->value => 'PAUSED',
            WorkflowTacheEnum::REVISION_NECESSAIRE->value => 'IN_PROGRESS',
            WorkflowTacheEnum::READY_FOR_LIVE_CODING->value => 'READY_FOR_LIVE_CODING',
            WorkflowTacheEnum::IN_LIVE_CODING->value => 'IN_LIVE_CODING',
            WorkflowTacheEnum::TO_APPROVE->value => 'TO_APPROVE',
            WorkflowTacheEnum::NOT_VALIDATED->value => 'TODO',
            WorkflowTacheEnum::LATE->value => 'IN_PROGRESS',
            WorkflowTacheEnum::APPROVED->value => 'DONE',
        ];

        $codeChapitre = $mapping[$etatTache->workflowTache->code] ?? null;

        return $codeChapitre ? EtatRealisationChapitre::where('code', $codeChapitre)->first() : null;
    }

    public function serializeItem(Model $item): array
    {
        $item->loadMissing([
            'chapitre',
            'etatRealisationChapitre.sysColor',
            'realisationUa.uniteApprentissage',
            'realisationUa.realisationMicroCompetence.microCompetence',
            'realisationTache.realisationProjet.affectationProjet.projet',
        ]);

        $data = parent::serializeItem($item);

        return array_merge($data, [
            'chapitre_label' => (string) ($item->chapitre ?? '—'),
            'chapitre_lien' => $item->chapitre?->lien,
            'ua_nom' => (string) ($item->realisationUa?->uniteApprentissage?->nom ?? $item->realisationUa?->uniteApprentissage ?? '—'),
            'micro_titre' => (string) ($item->realisationUa?->realisationMicroCompetence?->microCompetence?->titre ?? ''),
            'projet_label' => (string) ($item->realisationTache?->realisationProjet?->affectationProjet?->projet ?? ''),
            'etat_nom' => $item->etatRealisationChapitre?->nom ?? '—',
            'etat_color' => $item->etatRealisationChapitre?->sysColor?->hex ?? '#6c757d',
        ]);
    }
}
