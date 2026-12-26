<?php
// Gapp v3



namespace Modules\PkgAutorisation\Controllers\Base;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgApprenants\Services\NationaliteService;
use Modules\PkgApprenants\Services\NiveauxScolaireService;
use Modules\PkgApprenants\Services\SousGroupeService;
use Modules\PkgApprentissage\Models\EtatRealisationCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationModule;
use Modules\PkgApprentissage\Services\RealisationCompetenceService;
use Modules\PkgApprentissage\Services\RealisationModuleService;
use Modules\PkgAutorisation\App\Exports\UserExport;
use Modules\PkgAutorisation\App\Imports\UserImport;
use Modules\PkgAutorisation\App\Requests\UserRequest;
use Modules\PkgAutorisation\Services\RoleService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\CompetenceService;
use Modules\PkgCompetences\Services\MicroCompetenceService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgEvaluateurs\Models\EtatEvaluationProjet;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\ModuleService;
use Modules\PkgFormation\Services\SpecialiteService;
use Modules\PkgQcm\Models\EtatRealisationQcm;
use Modules\PkgQcm\Services\AffectationQcmProjetService;
use Modules\PkgQcm\Services\QcmService;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité User.
 *
 * @gapp-version V3
 */
class BaseUserController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'user';
    protected string $viewPrefix = 'PkgAutorisation::user';
    protected string $routePrefix = 'users';
    protected string $bulkIdsKey = 'user_ids';
    protected string $formRequestClass = UserRequest::class;
    protected string $singularTranslationKey = 'PkgAutorisation::user.singular';
    protected string $pluralTranslationKey = 'PkgAutorisation::user.plural';

    protected array $nullableFields = ['email_verified_at', 'remember_token'];
    protected array $booleanFields = ['must_change_password'];
    protected array $defaultFormValues = [
        'name' => '',
        'email' => '',
        'email_verified_at' => '',
        'password' => '',
        'must_change_password' => false,
        'remember_token' => '',
        'roles' => [],
    ];

    protected ?string $exportClass = UserExport::class;
    protected ?string $importClass = UserImport::class;

    protected UserService $userService;
    protected RoleService $roleService;
    protected NationaliteService $nationaliteService;
    protected NiveauxScolaireService $niveauxScolaireService;
    protected SousGroupeService $sousGroupeService;
    protected GroupeService $groupeService;
    protected SeanceFormationService $seanceFormationService;
    protected CompetenceService $competenceService;
    protected RealisationModuleService $realisationModuleService;
    protected MicroCompetenceService $microCompetenceService;
    protected RealisationCompetenceService $realisationCompetenceService;
    protected ModuleService $moduleService;
    protected AffectationQcmProjetService $affectationQcmProjetService;
    protected QcmService $qcmService;
    protected SpecialiteService $specialiteService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected AnneeFormationService $anneeFormationService;
    protected SysColorService $sysColorService;
    protected RealisationTacheService $realisationTacheService;
    protected AffectationProjetService $affectationProjetService;
    protected RealisationProjetService $realisationProjetService;

    /**
     * Initialise les services nécessaires à l'entité User et à ses sélecteurs relationnels.
     */
    public function __construct(
        UserService $userService,
        RoleService $roleService,
        NationaliteService $nationaliteService,
        NiveauxScolaireService $niveauxScolaireService,
        SousGroupeService $sousGroupeService,
        GroupeService $groupeService,
        SeanceFormationService $seanceFormationService,
        CompetenceService $competenceService,
        RealisationModuleService $realisationModuleService,
        MicroCompetenceService $microCompetenceService,
        RealisationCompetenceService $realisationCompetenceService,
        ModuleService $moduleService,
        AffectationQcmProjetService $affectationQcmProjetService,
        QcmService $qcmService,
        SpecialiteService $specialiteService,
        UniteApprentissageService $uniteApprentissageService,
        AnneeFormationService $anneeFormationService,
        SysColorService $sysColorService,
        RealisationTacheService $realisationTacheService,
        AffectationProjetService $affectationProjetService,
        RealisationProjetService $realisationProjetService
    ) {
        parent::__construct();
        $this->service = $userService;
        $this->userService = $userService;
        $this->roleService = $roleService;
        $this->nationaliteService = $nationaliteService;
        $this->niveauxScolaireService = $niveauxScolaireService;
        $this->sousGroupeService = $sousGroupeService;
        $this->groupeService = $groupeService;
        $this->seanceFormationService = $seanceFormationService;
        $this->competenceService = $competenceService;
        $this->realisationModuleService = $realisationModuleService;
        $this->microCompetenceService = $microCompetenceService;
        $this->realisationCompetenceService = $realisationCompetenceService;
        $this->moduleService = $moduleService;
        $this->affectationQcmProjetService = $affectationQcmProjetService;
        $this->qcmService = $qcmService;
        $this->specialiteService = $specialiteService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->anneeFormationService = $anneeFormationService;
        $this->sysColorService = $sysColorService;
        $this->realisationTacheService = $realisationTacheService;
        $this->affectationProjetService = $affectationProjetService;
        $this->realisationProjetService = $realisationProjetService;
    }

    /**
     * Crée un(e) user validé(e) par `UserRequest` via `CrudController::handleStore()`.
     */
    public function store(UserRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) user validé(e) par `UserRequest` via `CrudController::handleUpdate()`.
     */
    public function update(UserRequest $request, string $id)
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
            'roles' => $this->roleService->allForSelect(),
            'nationalites' => $this->nationaliteService->allForSelect(),
            'niveauxScolaires' => $this->niveauxScolaireService->allForSelect(),
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'sousGroupes' => $this->sousGroupeService->allForSelect(),
            'groupes' => $this->groupeService->allForSelect(),
            'apprenantPermissions' => $this->buildEntityPermissions('apprenant'),
            'seanceFormations' => $this->seanceFormationService->allForSelect(),
            'presencePermissions' => $this->buildEntityPermissions('presence'),
            'competences' => $this->competenceService->allForSelect(),
            'realisationModules' => $this->realisationModuleService->allForSelect(),
            'etatRealisationCompetences' => EtatRealisationCompetence::with('sysColor')->orderBy('ordre')->get(),
            'realisationCompetencePermissions' => $this->buildEntityPermissions('realisationCompetence'),
            'microCompetences' => $this->microCompetenceService->allForSelect(),
            'etatRealisationMicroCompetences' => EtatRealisationMicroCompetence::with('sysColor')->orderBy('ordre')->get(),
            'realisationCompetences' => $this->realisationCompetenceService->allForSelect(),
            'realisationMicroCompetencePermissions' => $this->buildEntityPermissions('realisationMicroCompetence'),
            'modules' => $this->moduleService->allForSelect(),
            'etatRealisationModules' => EtatRealisationModule::with('sysColor')->orderBy('ordre')->get(),
            'realisationModulePermissions' => $this->buildEntityPermissions('realisationModule'),
            'affectationQcmProjets' => $this->affectationQcmProjetService->allForSelect(),
            'qcms' => $this->qcmService->allForSelect(),
            'etatRealisationQcms' => EtatRealisationQcm::with('sysColor')->get(),
            'realisationQcmPermissions' => $this->buildEntityPermissions('realisationQcm'),
            'specialites' => $this->specialiteService->allForSelect(),
            'formateurPermissions' => $this->buildEntityPermissions('formateur'),
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'chapitrePermissions' => $this->buildEntityPermissions('chapitre'),
            'anneeFormations' => $this->anneeFormationService->allForSelect(),
            'emploiTempPermissions' => $this->buildEntityPermissions('emploiTemp'),
            'workflowTaches' => WorkflowTache::with('sysColor')->orderBy('ordre')->get(),
            'sysColors' => $this->sysColorService->allForSelect(),
            'etatRealisationTachePermissions' => $this->buildEntityPermissions('etatRealisationTache'),
            'qcmPermissions' => $this->buildEntityPermissions('qcm'),
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'suiviAccompagnementPermissions' => $this->buildEntityPermissions('suiviAccompagnement'),
            'bordereauxOfficielPermissions' => $this->buildEntityPermissions('bordereauxOfficiel'),
            'affectationProjets' => $this->affectationProjetService->allForSelect(),
            'evaluateurPermissions' => $this->buildEntityPermissions('evaluateur'),
            'realisationProjets' => $this->realisationProjetService->allForSelect(),
            'etatEvaluationProjets' => EtatEvaluationProjet::with('sysColor')->orderBy('ordre')->get(),
            'evaluationRealisationProjetPermissions' => $this->buildEntityPermissions('evaluationRealisationProjet'),
            'profilePermissions' => $this->buildEntityPermissions('profile'),
            'notificationPermissions' => $this->buildEntityPermissions('notification'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->userService->getRelationsSummary($item);
    }

    public function initPassword(Request $request, string $id)
    {
        $this->userService->initPassword($id);
        if ($request->ajax()) {
            return JsonResponseHelper::success('Le mot de passe a été modifier avec succès');
        }
        return redirect()->route('users.index')->with(
            'success',
            'Le mot de passe a été modifier avec succès'
        );
    }
}
