<?php
// Gapp v3



namespace Modules\PkgApprentissage\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprentissage\App\Exports\RealisationModuleExport;
use Modules\PkgApprentissage\App\Imports\RealisationModuleImport;
use Modules\PkgApprentissage\App\Requests\RealisationModuleRequest;
use Modules\PkgApprentissage\Models\EtatRealisationCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationModule;
use Modules\PkgApprentissage\Services\EtatRealisationModuleService;
use Modules\PkgApprentissage\Services\RealisationModuleService;
use Modules\PkgCompetences\Services\CompetenceService;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgFormation\Services\ModuleService;

/**
 * Contrôleur de base généré par Gapp pour l'entité RealisationModule.
 *
 * @gapp-version V3
 */
class BaseRealisationModuleController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'realisationModule';
    protected string $viewPrefix = 'PkgApprentissage::realisationModule';
    protected string $routePrefix = 'realisationModules';
    protected string $bulkIdsKey = 'realisationModule_ids';
    protected string $formRequestClass = RealisationModuleRequest::class;
    protected string $singularTranslationKey = 'PkgApprentissage::realisationModule.singular';
    protected string $pluralTranslationKey = 'PkgApprentissage::realisationModule.plural';

    protected array $filterableFields = ['Module.Filiere_id', 'module_id', 'Apprenant.groupes.id', 'apprenant_id', 'etat_realisation_module_id'];
    protected array $nullableFields = ['etat_realisation_module_id', 'note_cache', 'bareme_cache', 'dernier_update', 'commentaire_formateur', 'date_debut', 'note_cc_officielle', 'date_fin', 'note_efm_officielle', 'taux_rythme_cache'];
    protected array $defaultFormValues = [
        'module_id' => '',
        'apprenant_id' => '',
        'progression_cache' => '',
        'etat_realisation_module_id' => '',
        'note_cache' => '',
        'bareme_cache' => '',
        'dernier_update' => '',
        'bareme_non_evalue_cache' => '',
        'commentaire_formateur' => '',
        'date_debut' => '',
        'note_cc_officielle' => '',
        'date_fin' => '',
        'note_efm_officielle' => '',
        'statut_docimologique' => '',
        'progression_ideal_cache' => '',
        'taux_rythme_cache' => '',
        'pourcentage_non_valide_cache' => '',
    ];

    protected ?string $exportClass = RealisationModuleExport::class;
    protected ?string $importClass = RealisationModuleImport::class;

    protected RealisationModuleService $realisationModuleService;
    protected ModuleService $moduleService;
    protected ApprenantService $apprenantService;
    protected EtatRealisationModuleService $etatRealisationModuleService;
    protected CompetenceService $competenceService;
    protected MicroCompetenceService $microCompetenceService;

    /**
     * Initialise les services nécessaires à l'entité RealisationModule et à ses sélecteurs relationnels.
     */
    public function __construct(
        RealisationModuleService $realisationModuleService,
        ModuleService $moduleService,
        ApprenantService $apprenantService,
        EtatRealisationModuleService $etatRealisationModuleService,
        CompetenceService $competenceService,
        MicroCompetenceService $microCompetenceService
    ) {
        parent::__construct();
        $this->service = $realisationModuleService;
        $this->realisationModuleService = $realisationModuleService;
        $this->moduleService = $moduleService;
        $this->apprenantService = $apprenantService;
        $this->etatRealisationModuleService = $etatRealisationModuleService;
        $this->competenceService = $competenceService;
        $this->microCompetenceService = $microCompetenceService;
    }

    /**
     * Crée un(e) realisationModule validé(e) par `RealisationModuleRequest` via `CrudController::handleStore()`.
     */
    public function store(RealisationModuleRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) realisationModule validé(e) par `RealisationModuleRequest` via `CrudController::handleUpdate()`.
     */
    public function update(RealisationModuleRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }

    /**
     * Fournit les collections relationnelles nécessaires aux filtres Select2 et modales.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return [
            'modules' => $this->moduleService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'etatRealisationModules' => EtatRealisationModule::with('sysColor')->orderBy('ordre')->get(),
            'competences' => $this->competenceService->allForSelect(),
            'etatRealisationCompetences' => EtatRealisationCompetence::with('sysColor')->orderBy('ordre')->get(),
            'realisationCompetencePermissions' => $this->buildEntityPermissions('realisationCompetence'),
            'microCompetences' => $this->microCompetenceService->allForSelect(),
            'etatRealisationMicroCompetences' => EtatRealisationMicroCompetence::with('sysColor')->orderBy('ordre')->get(),
            'realisationMicroCompetencePermissions' => $this->buildEntityPermissions('realisationMicroCompetence'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->realisationModuleService->getRelationsSummary($item);
    }
}
