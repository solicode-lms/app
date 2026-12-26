<?php
// Gapp v3



namespace Modules\PkgTableauBord\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\ModuleService;
use Modules\PkgTableauBord\App\Exports\BordereauxOfficielExport;
use Modules\PkgTableauBord\App\Imports\BordereauxOfficielImport;
use Modules\PkgTableauBord\App\Requests\BordereauxOfficielRequest;
use Modules\PkgTableauBord\Services\BordereauxOfficielService;

/**
 * Contrôleur de base généré par Gapp pour l'entité BordereauxOfficiel.
 *
 * @gapp-version V3
 */
class BaseBordereauxOfficielController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'bordereauxOfficiel';
    protected string $viewPrefix = 'PkgTableauBord::bordereauxOfficiel';
    protected string $routePrefix = 'bordereauxOfficiels';
    protected string $bulkIdsKey = 'bordereauxOfficiel_ids';
    protected string $formRequestClass = BordereauxOfficielRequest::class;
    protected string $singularTranslationKey = 'PkgTableauBord::bordereauxOfficiel.singular';
    protected string $pluralTranslationKey = 'PkgTableauBord::bordereauxOfficiel.plural';

    protected array $filterableFields = ['module_id', 'groupe_id', 'annee_formation_id', 'genere_par_user_id'];
    protected array $nullableFields = ['annee_formation_id', 'date_scellement', 'hash_signature', 'genere_par_user_id'];
    protected array $defaultFormValues = [
        'module_id' => '',
        'groupe_id' => '',
        'annee_formation_id' => '',
        'nb_apprenants' => '',
        'taux_conformite_calcul' => '',
        'statut' => '',
        'date_scellement' => '',
        'hash_signature' => '',
        'genere_par_user_id' => '',
    ];

    protected ?string $exportClass = BordereauxOfficielExport::class;
    protected ?string $importClass = BordereauxOfficielImport::class;

    protected BordereauxOfficielService $bordereauxOfficielService;
    protected ModuleService $moduleService;
    protected GroupeService $groupeService;
    protected AnneeFormationService $anneeFormationService;
    protected UserService $userService;

    /**
     * Initialise les services nécessaires à l'entité BordereauxOfficiel et à ses sélecteurs relationnels.
     */
    public function __construct(
        BordereauxOfficielService $bordereauxOfficielService,
        ModuleService $moduleService,
        GroupeService $groupeService,
        AnneeFormationService $anneeFormationService,
        UserService $userService
    ) {
        parent::__construct();
        $this->service = $bordereauxOfficielService;
        $this->bordereauxOfficielService = $bordereauxOfficielService;
        $this->moduleService = $moduleService;
        $this->groupeService = $groupeService;
        $this->anneeFormationService = $anneeFormationService;
        $this->userService = $userService;
    }

    /**
     * Crée un(e) bordereauxOfficiel validé(e) par `BordereauxOfficielRequest` via `CrudController::handleStore()`.
     */
    public function store(BordereauxOfficielRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) bordereauxOfficiel validé(e) par `BordereauxOfficielRequest` via `CrudController::handleUpdate()`.
     */
    public function update(BordereauxOfficielRequest $request, string $id)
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
            'groupes' => $this->groupeService->allForSelect(),
            'anneeFormations' => $this->anneeFormationService->allForSelect(),
            'genereParUsers' => $this->userService->allForSelect(),
        ];
    }
}
