<?php
// Gapp v3



namespace Modules\PkgApprenants\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgAbsences\Services\EmploiTempService;
use Modules\PkgApprenants\App\Exports\GroupeExport;
use Modules\PkgApprenants\App\Imports\GroupeImport;
use Modules\PkgApprenants\App\Requests\GroupeRequest;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgCreationProjet\Services\MobilisationUaService;
use Modules\PkgCreationProjet\Services\NatureLivrableService;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\Services\PhaseProjetService;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgEvaluateurs\Services\EvaluateurService;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FiliereService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgFormation\Services\ModuleService;
use Modules\PkgQcm\Services\QcmService;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgSessions\Services\SessionFormationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Groupe.
 *
 * @gapp-version V3
 */
class BaseGroupeController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'groupe';
    protected string $viewPrefix = 'PkgApprenants::groupe';
    protected string $routePrefix = 'groupes';
    protected string $bulkIdsKey = 'groupe_ids';
    protected string $formRequestClass = GroupeRequest::class;
    protected string $singularTranslationKey = 'PkgApprenants::groupe.singular';
    protected string $pluralTranslationKey = 'PkgApprenants::groupe.plural';

    protected array $filterableFields = ['filiere_id'];
    protected array $nullableFields = ['nom', 'description', 'filiere_id'];
    protected array $defaultFormValues = [
        'code' => '',
        'nom' => '',
        'description' => '',
        'filiere_id' => '',
        'apprenants' => [],
        'formateurs' => [],
    ];

    protected ?string $exportClass = GroupeExport::class;
    protected ?string $importClass = GroupeImport::class;

    protected GroupeService $groupeService;
    protected FiliereService $filiereService;
    protected AnneeFormationService $anneeFormationService;
    protected ApprenantService $apprenantService;
    protected FormateurService $formateurService;
    protected ProjetService $projetService;
    protected EvaluateurService $evaluateurService;
    protected QcmService $qcmService;
    protected TacheService $tacheService;
    protected ModuleService $moduleService;
    protected UserService $userService;
    protected SessionFormationService $sessionFormationService;
    protected SysColorService $sysColorService;
    protected NatureLivrableService $natureLivrableService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected PhaseProjetService $phaseProjetService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected ChapitreService $chapitreService;
    protected MobilisationUaService $mobilisationUaService;
    protected LivrableService $livrableService;
    protected EmploiTempService $emploiTempService;

    /**
     * Initialise les services nécessaires à l'entité Groupe et à ses sélecteurs relationnels.
     */
    public function __construct(
        GroupeService $groupeService,
        FiliereService $filiereService,
        AnneeFormationService $anneeFormationService,
        ApprenantService $apprenantService,
        FormateurService $formateurService,
        ProjetService $projetService,
        EvaluateurService $evaluateurService,
        QcmService $qcmService,
        TacheService $tacheService,
        ModuleService $moduleService,
        UserService $userService,
        SessionFormationService $sessionFormationService,
        SysColorService $sysColorService,
        NatureLivrableService $natureLivrableService,
        UniteApprentissageService $uniteApprentissageService,
        PhaseProjetService $phaseProjetService,
        PhaseEvaluationService $phaseEvaluationService,
        ChapitreService $chapitreService,
        MobilisationUaService $mobilisationUaService,
        LivrableService $livrableService,
        EmploiTempService $emploiTempService
    ) {
        parent::__construct();
        $this->service = $groupeService;
        $this->groupeService = $groupeService;
        $this->filiereService = $filiereService;
        $this->anneeFormationService = $anneeFormationService;
        $this->apprenantService = $apprenantService;
        $this->formateurService = $formateurService;
        $this->projetService = $projetService;
        $this->evaluateurService = $evaluateurService;
        $this->qcmService = $qcmService;
        $this->tacheService = $tacheService;
        $this->moduleService = $moduleService;
        $this->userService = $userService;
        $this->sessionFormationService = $sessionFormationService;
        $this->sysColorService = $sysColorService;
        $this->natureLivrableService = $natureLivrableService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->phaseProjetService = $phaseProjetService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->chapitreService = $chapitreService;
        $this->mobilisationUaService = $mobilisationUaService;
        $this->livrableService = $livrableService;
        $this->emploiTempService = $emploiTempService;
    }

    /**
     * Crée un(e) groupe validé(e) par `GroupeRequest` via `CrudController::handleStore()`.
     */
    public function store(GroupeRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) groupe validé(e) par `GroupeRequest` via `CrudController::handleUpdate()`.
     */
    public function update(GroupeRequest $request, string $id)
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
            'anneeFormations' => $this->anneeFormationService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'formateurs' => $this->formateurService->allForSelect(),
            'projets' => $this->projetService->allForSelect(),
            'evaluateurs' => $this->evaluateurService->allForSelect(),
            'affectationProjetPermissions' => $this->buildEntityPermissions('affectationProjet'),
            'qcms' => $this->qcmService->allForSelect(),
            'affectationQcmProjetPermissions' => $this->buildEntityPermissions('affectationQcmProjet'),
            'etatsRealisationProjets' => EtatsRealisationProjet::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjetPermissions' => $this->buildEntityPermissions('realisationProjet'),
            'taches' => $this->tacheService->allForSelect(),
            'tacheAffectationPermissions' => $this->buildEntityPermissions('tacheAffectation'),
            'modules' => $this->moduleService->allForSelect(),
            'genereParUsers' => $this->userService->allForSelect(),
            'bordereauxOfficielPermissions' => $this->buildEntityPermissions('bordereauxOfficiel'),
            'sessionFormations' => $this->sessionFormationService->allForSelect(),
            'projetPermissions' => $this->buildEntityPermissions('projet'),
            'groupes' => $this->groupeService->allForSelect(),
            'sysColors' => $this->sysColorService->allForSelect(),
            'equipeProjetPermissions' => $this->buildEntityPermissions('equipeProjet'),
            'natureLivrables' => $this->natureLivrableService->allForSelect(),
            'livrablePermissions' => $this->buildEntityPermissions('livrable'),
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'mobilisationUaPermissions' => $this->buildEntityPermissions('mobilisationUa'),
            'resourcePermissions' => $this->buildEntityPermissions('resource'),
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'phaseProjets' => $this->phaseProjetService->allForSelect(),
            'phaseEvaluations' => $this->phaseEvaluationService->allForSelect(),
            'chapitres' => $this->chapitreService->allForSelect(),
            'mobilisationUas' => $this->mobilisationUaService->allForSelect(),
            'projetOrigineNotes' => $this->projetService->allForSelect(),
            'livrables' => $this->livrableService->allForSelect(),
            'tachePermissions' => $this->buildEntityPermissions('tache'),
            'emploiTemps' => $this->emploiTempService->allForSelect(),
            'seancePlanningPermissions' => $this->buildEntityPermissions('seancePlanning'),
            'seanceFormationPermissions' => $this->buildEntityPermissions('seanceFormation'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->groupeService->getRelationsSummary($item);
    }
}
