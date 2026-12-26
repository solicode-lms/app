<?php
// Gapp v3



namespace Modules\PkgFormation\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgFormation\App\Exports\ModuleExport;
use Modules\PkgFormation\App\Imports\ModuleImport;
use Modules\PkgFormation\App\Requests\ModuleRequest;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgFormation\Services\ModuleService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Module.
 *
 * @gapp-version V3
 */
class BaseModuleController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'module';
    protected string $viewPrefix = 'PkgFormation::module';
    protected string $routePrefix = 'modules';
    protected string $bulkIdsKey = 'module_ids';
    protected string $formRequestClass = ModuleRequest::class;
    protected string $singularTranslationKey = 'PkgFormation::module.singular';
    protected string $pluralTranslationKey = 'PkgFormation::module.plural';

    protected array $filterableFields = ['filiere_id'];
    protected array $nullableFields = ['description'];
    protected array $booleanFields = ['isHaveUa'];
    protected array $defaultFormValues = [
        'code' => '',
        'nom' => '',
        'description' => '',
        'masse_horaire' => '',
        'filiere_id' => '',
        'isHaveUa' => false,
    ];

    protected ?string $exportClass = ModuleExport::class;
    protected ?string $importClass = ModuleImport::class;

    protected ModuleService $moduleService;
    protected FiliereService $filiereService;
    protected GroupeService $groupeService;
    protected AnneeFormationService $anneeFormationService;
    protected UserService $userService;

    /**
     * Initialise les services nécessaires à l'entité Module et à ses sélecteurs relationnels.
     */
    public function __construct(
        ModuleService $moduleService,
        FiliereService $filiereService,
        GroupeService $groupeService,
        AnneeFormationService $anneeFormationService,
        UserService $userService
    ) {
        parent::__construct();
        $this->service = $moduleService;
        $this->moduleService = $moduleService;
        $this->filiereService = $filiereService;
        $this->groupeService = $groupeService;
        $this->anneeFormationService = $anneeFormationService;
        $this->userService = $userService;
    }

    /**
     * Crée un(e) module validé(e) par `ModuleRequest` via `CrudController::handleStore()`.
     */
    public function store(ModuleRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) module validé(e) par `ModuleRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ModuleRequest $request, string $id)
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
            'filieres' => $this->filiereService->allForSelect(),
            'competencePermissions' => $this->buildEntityPermissions('competence'),
            'microCompetencePermissions' => $this->buildEntityPermissions('microCompetence'),
            'groupes' => $this->groupeService->allForSelect(),
            'anneeFormations' => $this->anneeFormationService->allForSelect(),
            'genereParUsers' => $this->userService->allForSelect(),
            'bordereauxOfficielPermissions' => $this->buildEntityPermissions('bordereauxOfficiel'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->moduleService->getRelationsSummary($item);
    }
}
