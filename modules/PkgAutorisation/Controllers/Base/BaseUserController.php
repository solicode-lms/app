<?php
// Gapp v3



namespace Modules\PkgAutorisation\Controllers\Base;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgAbsences\Services\PresenceService;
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
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgFormation\Services\SpecialiteService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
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
    protected FormateurService $formateurService;
    protected SysColorService $sysColorService;
    protected PresenceService $presenceService;
    protected RealisationTacheService $realisationTacheService;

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
        FormateurService $formateurService,
        SysColorService $sysColorService,
        PresenceService $presenceService,
        RealisationTacheService $realisationTacheService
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
        $this->formateurService = $formateurService;
        $this->sysColorService = $sysColorService;
        $this->presenceService = $presenceService;
        $this->realisationTacheService = $realisationTacheService;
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
            'roles' => $this->roleService->all(),
            'nationalites' => $this->nationaliteService->all(),
            'niveauxScolaires' => $this->niveauxScolaireService->all(),
            'users' => $this->userService->all(),
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'sousGroupes' => $this->sousGroupeService->all(),
            'groupes' => $this->groupeService->all(),
            'apprenantPermissions' => $this->buildEntityPermissions('apprenant'),
            'specialites' => $this->specialiteService->all(),
            'formateurPermissions' => $this->buildEntityPermissions('formateur'),
            'uniteApprentissages' => $this->uniteApprentissageService->all(),
            'formateurs' => $this->formateurService->all(),
            'chapitrePermissions' => $this->buildEntityPermissions('chapitre'),
            'workflowTaches' => WorkflowTache::with('sysColor')->orderBy('ordre')->get(),
            'sysColors' => $this->sysColorService->all(),
            'etatRealisationTachePermissions' => $this->buildEntityPermissions('etatRealisationTache'),
            'presences' => $this->presenceService->all(),
            'realisationTaches' => $this->realisationTacheService->all(),
            'ancienEtatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'presenceTacheAbsencePermissions' => $this->buildEntityPermissions('presenceTacheAbsence'),
            'suiviAccompagnementPermissions' => $this->buildEntityPermissions('suiviAccompagnement'),
            'profilePermissions' => $this->buildEntityPermissions('profile'),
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
