<?php
// Gapp v3



namespace Modules\PkgFormation\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgAbsences\Services\EmploiTempService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgCreationProjet\Services\NatureLivrableService;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgFormation\App\Exports\AnneeFormationExport;
use Modules\PkgFormation\App\Imports\AnneeFormationImport;
use Modules\PkgFormation\App\Requests\AnneeFormationRequest;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgFormation\Services\ModuleService;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgSessions\Services\SessionFormationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité AnneeFormation.
 *
 * @gapp-version V3
 */
class BaseAnneeFormationController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'anneeFormation';
    protected string $viewPrefix = 'PkgFormation::anneeFormation';
    protected string $routePrefix = 'anneeFormations';
    protected string $bulkIdsKey = 'anneeFormation_ids';
    protected string $formRequestClass = AnneeFormationRequest::class;
    protected string $singularTranslationKey = 'PkgFormation::anneeFormation.singular';
    protected string $pluralTranslationKey = 'PkgFormation::anneeFormation.plural';

    protected array $defaultFormValues = [
        'titre' => '',
        'date_debut' => '',
        'date_fin' => '',
    ];

    protected ?string $exportClass = AnneeFormationExport::class;
    protected ?string $importClass = AnneeFormationImport::class;

    protected AnneeFormationService $anneeFormationService;
    protected ProjetService $projetService;
    protected GroupeService $groupeService;
    protected EvaluateurService $evaluateurService;
    protected ApprenantService $apprenantService;
    protected TacheService $tacheService;
    protected ModuleService $moduleService;
    protected UserService $userService;
    protected FiliereService $filiereService;
    protected FormateurService $formateurService;
    protected SessionFormationService $sessionFormationService;
    protected EmploiTempService $emploiTempService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected NatureLivrableService $natureLivrableService;

    /**
     * Initialise les services nécessaires à l'entité AnneeFormation et à ses sélecteurs relationnels.
     */
    public function __construct(
        AnneeFormationService $anneeFormationService,
        ProjetService $projetService,
        GroupeService $groupeService,
        EvaluateurService $evaluateurService,
        ApprenantService $apprenantService,
        TacheService $tacheService,
        ModuleService $moduleService,
        UserService $userService,
        FiliereService $filiereService,
        FormateurService $formateurService,
        SessionFormationService $sessionFormationService,
        EmploiTempService $emploiTempService,
        UniteApprentissageService $uniteApprentissageService,
        NatureLivrableService $natureLivrableService
    ) {
        parent::__construct();
        $this->service = $anneeFormationService;
        $this->anneeFormationService = $anneeFormationService;
        $this->projetService = $projetService;
        $this->groupeService = $groupeService;
        $this->evaluateurService = $evaluateurService;
        $this->apprenantService = $apprenantService;
        $this->tacheService = $tacheService;
        $this->moduleService = $moduleService;
        $this->userService = $userService;
        $this->filiereService = $filiereService;
        $this->formateurService = $formateurService;
        $this->sessionFormationService = $sessionFormationService;
        $this->emploiTempService = $emploiTempService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->natureLivrableService = $natureLivrableService;
    }

    /**
     * Crée un(e) anneeFormation validé(e) par `AnneeFormationRequest` via `CrudController::handleStore()`.
     */
    public function store(AnneeFormationRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) anneeFormation validé(e) par `AnneeFormationRequest` via `CrudController::handleUpdate()`.
     */
    public function update(AnneeFormationRequest $request, string $id)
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
            'projets' => $this->projetService->allForSelect(),
            'groupes' => $this->groupeService->allForSelect(),
            'evaluateurs' => $this->evaluateurService->allForSelect(),
            'affectationProjetPermissions' => $this->buildEntityPermissions('affectationProjet'),
            'apprenants' => $this->apprenantService->allForSelect(),
            'etatsRealisationProjets' => EtatsRealisationProjet::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjetPermissions' => $this->buildEntityPermissions('realisationProjet'),
            'taches' => $this->tacheService->allForSelect(),
            'tacheAffectationPermissions' => $this->buildEntityPermissions('tacheAffectation'),
            'modules' => $this->moduleService->allForSelect(),
            'genereParUsers' => $this->userService->allForSelect(),
            'bordereauxOfficielPermissions' => $this->buildEntityPermissions('bordereauxOfficiel'),
            'filieres' => $this->filiereService->allForSelect(),
            'formateurs' => $this->formateurService->allForSelect(),
            'groupePermissions' => $this->buildEntityPermissions('groupe'),
            'anneeFormations' => $this->anneeFormationService->allForSelect(),
            'sessionFormations' => $this->sessionFormationService->allForSelect(),
            'projetPermissions' => $this->buildEntityPermissions('projet'),
            'emploiTemps' => $this->emploiTempService->allForSelect(),
            'seancePlanningPermissions' => $this->buildEntityPermissions('seancePlanning'),
            'emploiTempPermissions' => $this->buildEntityPermissions('emploiTemp'),
            'sessionFormationPermissions' => $this->buildEntityPermissions('sessionFormation'),
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'alignementUaPermissions' => $this->buildEntityPermissions('alignementUa'),
            'natureLivrables' => $this->natureLivrableService->allForSelect(),
            'livrableSessionPermissions' => $this->buildEntityPermissions('livrableSession'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->anneeFormationService->getRelationsSummary($item);
    }
}
