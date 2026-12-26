<?php
// Gapp v3



namespace Modules\PkgApprentissage\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprentissage\Models\EtatRealisationCompetence;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgApprentissage\Models\RealisationModule;
use Modules\PkgApprentissage\Services\EtatRealisationCompetenceService;
use Modules\PkgApprentissage\Services\RealisationModuleService;
use Modules\PkgCompetences\Models\Competence;
use Modules\PkgCompetences\Services\CompetenceService;

/**
 * Service de base généré par Gapp pour l'entité RealisationCompetence.
 *
 * @gapp-version V3
 */
class BaseRealisationCompetenceService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour RealisationCompetence.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'competence_id',
        'realisation_module_id',
        'apprenant_id',
        'progression_cache',
        'note_cache',
        'etat_realisation_competence_id',
        'bareme_cache',
        'bareme_non_evalue_cache',
        'dernier_update',
        'commentaire_formateur',
        'date_debut',
        'date_fin',
        'reference',
        'progression_ideal_cache',
        'taux_rythme_cache',
        'pourcentage_non_valide_cache',
    ];

    protected array $index_with_relations = ['competence', 'realisationModule', 'apprenant', 'etatRealisationCompetence.sysColor'];
    protected array $dateTimeFields = ['dernier_update', 'date_debut', 'date_fin'];
    protected array $manyToOneMeta = ['competence' => 'code', 'realisationModule' => 'id', 'apprenant' => 'nom', 'etatRealisationCompetence' => 'code'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'competence_id',
        'progression_cache',
        'note_cache',
    ];

    protected array $inlineFieldTypes = [
        'competence_id' => 'select',
        'progression_cache' => 'number',
        'note_cache' => 'number',
    ];

    /**
     * Constructeur de BaseRealisationCompetenceService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new RealisationCompetence());
        $this->title = __('PkgApprentissage::realisationCompetence.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $competenceService = new CompetenceService();
        $competenceIds = $this->getAvailableFilterValues('competence_id');
        $competences = $competenceService->getByIds($competenceIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgCompetences::competence.plural'),
            'competence_id',
            Competence::class,
            'code',
            $competences
        );

        $realisationModuleService = new RealisationModuleService();
        $realisationModuleIds = $this->getAvailableFilterValues('realisation_module_id');
        $realisationModules = $realisationModuleService->getByIds($realisationModuleIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprentissage::realisationModule.plural'),
            'realisation_module_id',
            RealisationModule::class,
            'id',
            $realisationModules
        );

        if (!$this->shouldScopeByOwnership()) {
            $apprenantService = new ApprenantService();
            $apprenantIds = $this->getAvailableFilterValues('apprenant_id');
            $apprenants = $apprenantService->getByIds($apprenantIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgApprenants::apprenant.plural'),
                'apprenant_id',
                Apprenant::class,
                'nom',
                $apprenants
            );
        }

        $etatRealisationCompetenceService = new EtatRealisationCompetenceService();
        $etatRealisationCompetenceIds = $this->getAvailableFilterValues('etat_realisation_competence_id');
        $etatRealisationCompetences = $etatRealisationCompetenceService->getByIds($etatRealisationCompetenceIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprentissage::etatRealisationCompetence.plural'),
            'etat_realisation_competence_id',
            EtatRealisationCompetence::class,
            'code',
            $etatRealisationCompetences
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(RealisationCompetence $realisationCompetence, int $limit = 10): array
    {
        $realisationMicroCompetencesCount = $realisationCompetence->realisationMicroCompetences()->toBase()->count();
        $realisationMicroCompetencesPreview = $realisationCompetence->realisationMicroCompetences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'micro_competence_id', 'apprenant_id', 'progression_cache', 'note_cache', 'etat_realisation_micro_competence_id', 'bareme_cache', 'bareme_non_evalue_cache', 'commentaire_formateur', 'date_debut', 'date_fin', 'dernier_update', 'realisation_competence_id', 'reference', 'lien_livrable', 'progression_ideal_cache', 'taux_rythme_cache', 'pourcentage_non_valide_cache'])
            ->map(static fn ($realisationMicroCompetence) => [
                'id' => $realisationMicroCompetence->id,
                'progression_cache' => $realisationMicroCompetence->progression_cache,
                'note_cache' => $realisationMicroCompetence->note_cache,
                'bareme_cache' => $realisationMicroCompetence->bareme_cache,
                'bareme_non_evalue_cache' => $realisationMicroCompetence->bareme_non_evalue_cache,
                'commentaire_formateur' => $realisationMicroCompetence->commentaire_formateur,
                'reference' => $realisationMicroCompetence->reference,
                'lien_livrable' => $realisationMicroCompetence->lien_livrable,
                'progression_ideal_cache' => $realisationMicroCompetence->progression_ideal_cache,
                'taux_rythme_cache' => $realisationMicroCompetence->taux_rythme_cache,
                'pourcentage_non_valide_cache' => $realisationMicroCompetence->pourcentage_non_valide_cache,
                'date_debut' => $realisationMicroCompetence->date_debut
                    ? Carbon::parse($realisationMicroCompetence->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationMicroCompetence->date_fin
                    ? Carbon::parse($realisationMicroCompetence->date_fin)->format('Y-m-d H:i')
                    : null,
                'dernier_update' => $realisationMicroCompetence->dernier_update
                    ? Carbon::parse($realisationMicroCompetence->dernier_update)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'realisationMicroCompetences_count' => $realisationMicroCompetencesCount,
            'realisationMicroCompetences_preview' => $realisationMicroCompetencesPreview,
        ];
    }
}
