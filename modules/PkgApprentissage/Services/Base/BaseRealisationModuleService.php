<?php
// Gapp v3



namespace Modules\PkgApprentissage\Services\Base;

use Illuminate\Support\Carbon;
use Modules\Core\Services\Base3Service;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgApprentissage\Models\EtatRealisationModule;
use Modules\PkgApprentissage\Models\RealisationModule;
use Modules\PkgApprentissage\Services\EtatRealisationModuleService;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Module;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgFormation\Services\ModuleService;

/**
 * Service de base généré par Gapp pour l'entité RealisationModule.
 *
 * @gapp-version V3
 */
class BaseRealisationModuleService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour RealisationModule.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'module_id',
        'apprenant_id',
        'progression_cache',
        'etat_realisation_module_id',
        'note_cache',
        'bareme_cache',
        'dernier_update',
        'bareme_non_evalue_cache',
        'commentaire_formateur',
        'date_debut',
        'note_cc_officielle',
        'date_fin',
        'note_efm_officielle',
        'statut_docimologique',
        'reference',
        'progression_ideal_cache',
        'taux_rythme_cache',
        'pourcentage_non_valide_cache',
    ];

    protected array $index_with_relations = ['module', 'apprenant', 'etatRealisationModule.sysColor'];
    protected array $dateTimeFields = ['dernier_update', 'date_debut', 'date_fin'];
    protected array $manyToOneMeta = ['module' => 'code', 'apprenant' => 'nom', 'etatRealisationModule' => 'code'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'module_id',
        'progression_cache',
        'note_cache',
    ];

    protected array $inlineFieldTypes = [
        'module_id' => 'select',
        'progression_cache' => 'number',
        'note_cache' => 'number',
    ];

    /**
     * Constructeur de BaseRealisationModuleService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new RealisationModule());
        $this->title = __('PkgApprentissage::realisationModule.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $filiereService = new FiliereService();
        $filiereIds = $this->getAvailableFilterValues('Module.Filiere_id');
        $filieres = $filiereService->getByIds($filiereIds);

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgFormation::filiere.plural'),
            'Module.Filiere_id',
            Filiere::class,
            'id',
            'id',
            $filieres,
            '[name=\'module_id\'],[name=\'Apprenant.groupes.id\']',
            route('modules.getData') . ',' . route('groupes.getData'),
            'filiere_id,filiere_id'
        );

        $moduleService = new ModuleService();
        $moduleIds = $this->getAvailableFilterValues('module_id');
        $modules = $moduleService->getByIds($moduleIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgFormation::module.plural'),
            'module_id',
            Module::class,
            'code',
            $modules
        );

        $groupeService = new GroupeService();
        $groupeIds = $this->getAvailableFilterValues('Apprenant.groupes.id');
        $groupes = $groupeService->getByIds($groupeIds);

        $this->fieldsFilterable[] = $this->generateRelationFilter(
            __('PkgApprenants::groupe.plural'),
            'Apprenant.groupes.id',
            Groupe::class,
            'id',
            'id',
            $groupes,
            '[name=\'apprenant_id\']',
            route('apprenants.getData'),
            'groupes.id'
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

        $etatRealisationModuleService = new EtatRealisationModuleService();
        $etatRealisationModuleIds = $this->getAvailableFilterValues('etat_realisation_module_id');
        $etatRealisationModules = $etatRealisationModuleService->getByIds($etatRealisationModuleIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgApprentissage::etatRealisationModule.plural'),
            'etat_realisation_module_id',
            EtatRealisationModule::class,
            'code',
            $etatRealisationModules
        );
    }

    /**
     * Retourne un résumé sécurisé des relations HasMany pour la modale Détail V3.
     *
     * @return array<string, mixed>
     */
    public function getRelationsSummary(RealisationModule $realisationModule, int $limit = 10): array
    {
        $realisationCompetencesCount = $realisationModule->realisationCompetences()->toBase()->count();
        $realisationCompetencesPreview = $realisationModule->realisationCompetences()
            ->latest('id')
            ->take($limit)
            ->get(['id', 'competence_id', 'realisation_module_id', 'apprenant_id', 'progression_cache', 'note_cache', 'etat_realisation_competence_id', 'bareme_cache', 'bareme_non_evalue_cache', 'dernier_update', 'commentaire_formateur', 'date_debut', 'date_fin', 'reference', 'progression_ideal_cache', 'taux_rythme_cache', 'pourcentage_non_valide_cache'])
            ->map(static fn ($realisationCompetence) => [
                'id' => $realisationCompetence->id,
                'progression_cache' => $realisationCompetence->progression_cache,
                'note_cache' => $realisationCompetence->note_cache,
                'bareme_cache' => $realisationCompetence->bareme_cache,
                'bareme_non_evalue_cache' => $realisationCompetence->bareme_non_evalue_cache,
                'commentaire_formateur' => $realisationCompetence->commentaire_formateur,
                'reference' => $realisationCompetence->reference,
                'progression_ideal_cache' => $realisationCompetence->progression_ideal_cache,
                'taux_rythme_cache' => $realisationCompetence->taux_rythme_cache,
                'pourcentage_non_valide_cache' => $realisationCompetence->pourcentage_non_valide_cache,
                'dernier_update' => $realisationCompetence->dernier_update
                    ? Carbon::parse($realisationCompetence->dernier_update)->format('Y-m-d H:i')
                    : null,
                'date_debut' => $realisationCompetence->date_debut
                    ? Carbon::parse($realisationCompetence->date_debut)->format('Y-m-d H:i')
                    : null,
                'date_fin' => $realisationCompetence->date_fin
                    ? Carbon::parse($realisationCompetence->date_fin)->format('Y-m-d H:i')
                    : null,
            ])
            ->values()
            ->all();

        return [
            'realisationCompetences_count' => $realisationCompetencesCount,
            'realisationCompetences_preview' => $realisationCompetencesPreview,
        ];
    }
}
