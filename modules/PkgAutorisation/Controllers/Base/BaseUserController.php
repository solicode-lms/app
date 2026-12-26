<?php
// Gapp v3



namespace Modules\PkgAutorisation\Controllers\Base;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgApprenants\Services\NationaliteService;
use Modules\PkgApprenants\Services\NiveauxScolaireService;
use Modules\PkgApprenants\Services\SousGroupeService;
use Modules\PkgAutorisation\App\Exports\UserExport;
use Modules\PkgAutorisation\App\Imports\UserImport;
use Modules\PkgAutorisation\App\Requests\UserRequest;
use Modules\PkgAutorisation\Services\RoleService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgEvaluateurs\Models\EtatEvaluationProjet;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\ModuleService;
use Modules\PkgFormation\Services\SpecialiteService;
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
    protected SpecialiteService $specialiteService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected SysColorService $sysColorService;
    protected RealisationTacheService $realisationTacheService;
    protected ModuleService $moduleService;
    protected AnneeFormationService $anneeFormationService;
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
        SpecialiteService $specialiteService,
        UniteApprentissageService $uniteApprentissageService,
        SysColorService $sysColorService,
        RealisationTacheService $realisationTacheService,
        ModuleService $moduleService,
        AnneeFormationService $anneeFormationService,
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
        $this->specialiteService = $specialiteService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->sysColorService = $sysColorService;
        $this->realisationTacheService = $realisationTacheService;
        $this->moduleService = $moduleService;
        $this->anneeFormationService = $anneeFormationService;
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
            'specialites' => $this->specialiteService->allForSelect(),
            'formateurPermissions' => $this->buildEntityPermissions('formateur'),
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'chapitrePermissions' => $this->buildEntityPermissions('chapitre'),
            'workflowTaches' => WorkflowTache::with('sysColor')->orderBy('ordre')->get(),
            'sysColors' => $this->sysColorService->allForSelect(),
            'etatRealisationTachePermissions' => $this->buildEntityPermissions('etatRealisationTache'),
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'suiviAccompagnementPermissions' => $this->buildEntityPermissions('suiviAccompagnement'),
            'modules' => $this->moduleService->allForSelect(),
            'anneeFormations' => $this->anneeFormationService->allForSelect(),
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
