<?php
// Gapp v3



namespace Modules\Core\Controllers\Base;

use Modules\Core\App\Exports\SysColorExport;
use Modules\Core\App\Imports\SysColorImport;
use Modules\Core\App\Requests\SysColorRequest;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgAutorisation\Services\RoleService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCreationProjet\Models\EquipeProjet;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgCreationProjet\Services\MobilisationUaService;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\Services\PhaseProjetService;
use Modules\PkgCreationTache\Services\TacheService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

/**
 * Contrôleur de base généré par Gapp pour l'entité SysColor.
 *
 * @gapp-version V3
 */
class BaseSysColorController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'sysColor';
    protected string $viewPrefix = 'Core::sysColor';
    protected string $routePrefix = 'sysColors';
    protected string $bulkIdsKey = 'sysColor_ids';
    protected string $formRequestClass = SysColorRequest::class;
    protected string $singularTranslationKey = 'Core::sysColor.singular';
    protected string $pluralTranslationKey = 'Core::sysColor.plural';

    protected array $defaultFormValues = [
        'name' => '',
        'hex' => '',
    ];

    protected ?string $exportClass = SysColorExport::class;
    protected ?string $importClass = SysColorImport::class;

    protected SysColorService $sysColorService;
    protected ProjetService $projetService;
    protected ApprenantService $apprenantService;
    protected PhaseProjetService $phaseProjetService;
    protected PhaseEvaluationService $phaseEvaluationService;
    protected ChapitreService $chapitreService;
    protected MobilisationUaService $mobilisationUaService;
    protected LivrableService $livrableService;
    protected TacheService $tacheService;
    protected RealisationProjetService $realisationProjetService;
    protected TacheAffectationService $tacheAffectationService;
    protected RealisationTacheService $realisationTacheService;
    protected UserService $userService;
    protected PresenceService $presenceService;
    protected FormateurService $formateurService;
    protected AffectationProjetService $affectationProjetService;
    protected RoleService $roleService;

    /**
     * Initialise les services nécessaires à l'entité SysColor et à ses sélecteurs relationnels.
     */
    public function __construct(
        SysColorService $sysColorService,
        ProjetService $projetService,
        ApprenantService $apprenantService,
        PhaseProjetService $phaseProjetService,
        PhaseEvaluationService $phaseEvaluationService,
        ChapitreService $chapitreService,
        MobilisationUaService $mobilisationUaService,
        LivrableService $livrableService,
        TacheService $tacheService,
        RealisationProjetService $realisationProjetService,
        TacheAffectationService $tacheAffectationService,
        RealisationTacheService $realisationTacheService,
        UserService $userService,
        PresenceService $presenceService,
        FormateurService $formateurService,
        AffectationProjetService $affectationProjetService,
        RoleService $roleService
    ) {
        parent::__construct();
        $this->service = $sysColorService;
        $this->sysColorService = $sysColorService;
        $this->projetService = $projetService;
        $this->apprenantService = $apprenantService;
        $this->phaseProjetService = $phaseProjetService;
        $this->phaseEvaluationService = $phaseEvaluationService;
        $this->chapitreService = $chapitreService;
        $this->mobilisationUaService = $mobilisationUaService;
        $this->livrableService = $livrableService;
        $this->tacheService = $tacheService;
        $this->realisationProjetService = $realisationProjetService;
        $this->tacheAffectationService = $tacheAffectationService;
        $this->realisationTacheService = $realisationTacheService;
        $this->userService = $userService;
        $this->presenceService = $presenceService;
        $this->formateurService = $formateurService;
        $this->affectationProjetService = $affectationProjetService;
        $this->roleService = $roleService;
    }

    /**
     * Crée un(e) sysColor validé(e) par `SysColorRequest` via `CrudController::handleStore()`.
     */
    public function store(SysColorRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) sysColor validé(e) par `SysColorRequest` via `CrudController::handleUpdate()`.
     */
    public function update(SysColorRequest $request, string $id)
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
            'sysColors' => $this->sysColorService->all(),
            'projets' => $this->projetService->all(),
            'apprenants' => $this->apprenantService->all(),
            'equipeProjetPermissions' => $this->buildEntityPermissions('equipeProjet'),
            'equipeProjets' => EquipeProjet::with('sysColor')->get(),
            'phaseProjets' => $this->phaseProjetService->all(),
            'phaseEvaluations' => $this->phaseEvaluationService->all(),
            'chapitres' => $this->chapitreService->all(),
            'mobilisationUas' => $this->mobilisationUaService->all(),
            'projetOrigineNotes' => $this->projetService->all(),
            'livrables' => $this->livrableService->all(),
            'tachePermissions' => $this->buildEntityPermissions('tache'),
            'taches' => $this->tacheService->all(),
            'etatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'realisationProjets' => $this->realisationProjetService->all(),
            'tacheAffectations' => $this->tacheAffectationService->all(),
            'realisationTachePermissions' => $this->buildEntityPermissions('realisationTache'),
            'realisationTaches' => $this->realisationTacheService->all(),
            'users' => $this->userService->all(),
            'historiqueRealisationTachePermissions' => $this->buildEntityPermissions('historiqueRealisationTache'),
            'liveCodingPermissions' => $this->buildEntityPermissions('liveCoding'),
            'presences' => $this->presenceService->all(),
            'ancienEtatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'presenceTacheAbsencePermissions' => $this->buildEntityPermissions('presenceTacheAbsence'),
            'revisionTachePermissions' => $this->buildEntityPermissions('revisionTache'),
            'formateurs' => $this->formateurService->all(),
            'suiviAccompagnementPermissions' => $this->buildEntityPermissions('suiviAccompagnement'),
            'affectationProjets' => $this->affectationProjetService->all(),
            'tacheAffectationPermissions' => $this->buildEntityPermissions('tacheAffectation'),
            'workflowTaches' => WorkflowTache::with('sysColor')->orderBy('ordre')->get(),
            'etatRealisationTachePermissions' => $this->buildEntityPermissions('etatRealisationTache'),
            'roles' => $this->roleService->all(),
            'widgetPermissions' => $this->buildEntityPermissions('widget'),
            'workflowTachePermissions' => $this->buildEntityPermissions('workflowTache'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->sysColorService->getRelationsSummary($item);
    }
}
