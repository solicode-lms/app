<?php
// Gapp v3



namespace Modules\PkgCompetences\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprentissage\Models\EtatRealisationCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Services\RealisationCompetenceService;
use Modules\PkgApprentissage\Services\RealisationModuleService;
use Modules\PkgCompetences\App\Exports\CompetenceExport;
use Modules\PkgCompetences\App\Imports\CompetenceImport;
use Modules\PkgCompetences\App\Requests\CompetenceRequest;
use Modules\PkgCompetences\Services\CompetenceService;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgFormation\Services\ModuleService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Competence.
 *
 * @gapp-version V3
 */
class BaseCompetenceController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'competence';
    protected string $viewPrefix = 'PkgCompetences::competence';
    protected string $routePrefix = 'competences';
    protected string $bulkIdsKey = 'competence_ids';
    protected string $formRequestClass = CompetenceRequest::class;
    protected string $singularTranslationKey = 'PkgCompetences::competence.singular';
    protected string $pluralTranslationKey = 'PkgCompetences::competence.plural';

    protected array $filterableFields = ['Module.Filiere_id', 'module_id'];
    protected array $nullableFields = ['mini_code', 'description'];
    protected array $defaultFormValues = [
        'code' => '',
        'mini_code' => '',
        'nom' => '',
        'module_id' => '',
        'description' => '',
    ];

    protected ?string $exportClass = CompetenceExport::class;
    protected ?string $importClass = CompetenceImport::class;

    protected CompetenceService $competenceService;
    protected ModuleService $moduleService;
    protected ApprenantService $apprenantService;
    protected RealisationCompetenceService $realisationCompetenceService;
    protected RealisationModuleService $realisationModuleService;
    protected MicroCompetenceService $microCompetenceService;

    /**
     * Initialise les services nécessaires à l'entité Competence et à ses sélecteurs relationnels.
     */
    public function __construct(
        CompetenceService $competenceService,
        ModuleService $moduleService,
        ApprenantService $apprenantService,
        RealisationCompetenceService $realisationCompetenceService,
        RealisationModuleService $realisationModuleService,
        MicroCompetenceService $microCompetenceService
    ) {
        parent::__construct();
        $this->service = $competenceService;
        $this->competenceService = $competenceService;
        $this->moduleService = $moduleService;
        $this->apprenantService = $apprenantService;
        $this->realisationCompetenceService = $realisationCompetenceService;
        $this->realisationModuleService = $realisationModuleService;
        $this->microCompetenceService = $microCompetenceService;
    }

    /**
     * Crée un(e) competence validé(e) par `CompetenceRequest` via `CrudController::handleStore()`.
     */
    public function store(CompetenceRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) competence validé(e) par `CompetenceRequest` via `CrudController::handleUpdate()`.
     */
    public function update(CompetenceRequest $request, string $id)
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
            'microCompetencePermissions' => $this->buildEntityPermissions('microCompetence'),
            'apprenants' => $this->apprenantService->allForSelect(),
            'etatRealisationMicroCompetences' => EtatRealisationMicroCompetence::with('sysColor')->orderBy('ordre')->get(),
            'realisationCompetences' => $this->realisationCompetenceService->allForSelect(),
            'realisationMicroCompetencePermissions' => $this->buildEntityPermissions('realisationMicroCompetence'),
            'uniteApprentissagePermissions' => $this->buildEntityPermissions('uniteApprentissage'),
            'realisationModules' => $this->realisationModuleService->allForSelect(),
            'etatRealisationCompetences' => EtatRealisationCompetence::with('sysColor')->orderBy('ordre')->get(),
            'realisationCompetencePermissions' => $this->buildEntityPermissions('realisationCompetence'),
            'microCompetences' => $this->microCompetenceService->allForSelect(),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->competenceService->getRelationsSummary($item);
    }
}
