<?php
// Gapp v3



namespace Modules\PkgFormation\Controllers\Base;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgFormation\App\Exports\FormateurExport;
use Modules\PkgFormation\App\Imports\FormateurImport;
use Modules\PkgFormation\App\Requests\FormateurRequest;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgFormation\Services\SpecialiteService;
use Modules\PkgQcm\Models\EtatRealisationQcm;
use Modules\PkgQcm\Services\AffectationQcmProjetService;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Formateur.
 *
 * @gapp-version V3
 */
class BaseFormateurController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'formateur';
    protected string $viewPrefix = 'PkgFormation::formateur';
    protected string $routePrefix = 'formateurs';
    protected string $bulkIdsKey = 'formateur_ids';
    protected string $formRequestClass = FormateurRequest::class;
    protected string $singularTranslationKey = 'PkgFormation::formateur.singular';
    protected string $pluralTranslationKey = 'PkgFormation::formateur.plural';

    protected array $filterableFields = ['specialite_id', 'groupe_id', 'user_id'];
    protected array $nullableFields = ['email', 'tele_num', 'user_id'];
    protected array $defaultFormValues = [
        'matricule' => '',
        'nom' => '',
        'prenom' => '',
        'specialites' => [],
        'groupes' => [],
        'email' => '',
        'tele_num' => '',
        'user_id' => '',
    ];

    protected ?string $exportClass = FormateurExport::class;
    protected ?string $importClass = FormateurImport::class;

    protected FormateurService $formateurService;
    protected SpecialiteService $specialiteService;
    protected GroupeService $groupeService;
    protected UserService $userService;
    protected UniteApprentissageService $uniteApprentissageService;
    protected SysColorService $sysColorService;
    protected PresenceService $presenceService;
    protected RealisationTacheService $realisationTacheService;
    protected AnneeFormationService $anneeFormationService;
    protected AffectationProjetService $affectationProjetService;
    protected AffectationQcmProjetService $affectationQcmProjetService;
    protected ApprenantService $apprenantService;

    /**
     * Initialise les services nécessaires à l'entité Formateur et à ses sélecteurs relationnels.
     */
    public function __construct(
        FormateurService $formateurService,
        SpecialiteService $specialiteService,
        GroupeService $groupeService,
        UserService $userService,
        UniteApprentissageService $uniteApprentissageService,
        SysColorService $sysColorService,
        PresenceService $presenceService,
        RealisationTacheService $realisationTacheService,
        AnneeFormationService $anneeFormationService,
        AffectationProjetService $affectationProjetService,
        AffectationQcmProjetService $affectationQcmProjetService,
        ApprenantService $apprenantService
    ) {
        parent::__construct();
        $this->service = $formateurService;
        $this->formateurService = $formateurService;
        $this->specialiteService = $specialiteService;
        $this->groupeService = $groupeService;
        $this->userService = $userService;
        $this->uniteApprentissageService = $uniteApprentissageService;
        $this->sysColorService = $sysColorService;
        $this->presenceService = $presenceService;
        $this->realisationTacheService = $realisationTacheService;
        $this->anneeFormationService = $anneeFormationService;
        $this->affectationProjetService = $affectationProjetService;
        $this->affectationQcmProjetService = $affectationQcmProjetService;
        $this->apprenantService = $apprenantService;
    }

    /**
     * Crée un(e) formateur validé(e) par `FormateurRequest` via `CrudController::handleStore()`.
     */
    public function store(FormateurRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) formateur validé(e) par `FormateurRequest` via `CrudController::handleUpdate()`.
     */
    public function update(FormateurRequest $request, string $id)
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
            'users' => $this->userService->allForSelect(),
            'specialites' => $this->specialiteService->allForSelect(),
            'groupes' => $this->groupeService->allForSelect(),
            'uniteApprentissages' => $this->uniteApprentissageService->allForSelect(),
            'chapitrePermissions' => $this->buildEntityPermissions('chapitre'),
            'workflowTaches' => WorkflowTache::with('sysColor')->orderBy('ordre')->get(),
            'sysColors' => $this->sysColorService->allForSelect(),
            'etatRealisationTachePermissions' => $this->buildEntityPermissions('etatRealisationTache'),
            'presences' => $this->presenceService->allForSelect(),
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'presenceTacheAbsencePermissions' => $this->buildEntityPermissions('presenceTacheAbsence'),
            'anneeFormations' => $this->anneeFormationService->allForSelect(),
            'emploiTempPermissions' => $this->buildEntityPermissions('emploiTemp'),
            'seancePlanningPermissions' => $this->buildEntityPermissions('seancePlanning'),
            'qcmPermissions' => $this->buildEntityPermissions('qcm'),
            'affectationProjets' => $this->affectationProjetService->allForSelect(),
            'affectationQcmProjetPermissions' => $this->buildEntityPermissions('affectationQcmProjet'),
            'questionPermissions' => $this->buildEntityPermissions('question'),
            'affectationQcmProjets' => $this->affectationQcmProjetService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'etatRealisationQcms' => EtatRealisationQcm::with('sysColor')->get(),
            'realisationQcmPermissions' => $this->buildEntityPermissions('realisationQcm'),
            'suiviAccompagnementPermissions' => $this->buildEntityPermissions('suiviAccompagnement'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->formateurService->getRelationsSummary($item);
    }

    public function initPassword(Request $request, string $id)
    {
        $this->formateurService->initPassword($id);
        if ($request->ajax()) {
            return JsonResponseHelper::success('Le mot de passe a été modifier avec succès');
        }
        return redirect()->route('formateurs.index')->with(
            'success',
            'Le mot de passe a été modifier avec succès'
        );
    }
}
