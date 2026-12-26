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
use Modules\PkgCompetences\Services\ChapitreService;
use Modules\PkgCompetences\Services\PhaseEvaluationService;
use Modules\PkgCreationProjet\Services\LivrableService;
use Modules\PkgCreationProjet\Services\MobilisationUaService;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\Services\PhaseProjetService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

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
    protected FormateurService $formateurService;
    protected PresenceService $presenceService;
    protected RealisationTacheService $realisationTacheService;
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
        FormateurService $formateurService,
        PresenceService $presenceService,
        RealisationTacheService $realisationTacheService,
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
        $this->formateurService = $formateurService;
        $this->presenceService = $presenceService;
        $this->realisationTacheService = $realisationTacheService;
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
            'projets' => $this->projetService->allForSelect(),
            'apprenants' => $this->apprenantService->allForSelect(),
            'equipeProjetPermissions' => $this->buildEntityPermissions('equipeProjet'),
            'phaseProjets' => $this->phaseProjetService->allForSelect(),
            'phaseEvaluations' => $this->phaseEvaluationService->allForSelect(),
            'chapitres' => $this->chapitreService->allForSelect(),
            'mobilisationUas' => $this->mobilisationUaService->allForSelect(),
            'projetOrigineNotes' => $this->projetService->allForSelect(),
            'livrables' => $this->livrableService->allForSelect(),
            'tachePermissions' => $this->buildEntityPermissions('tache'),
            'workflowTaches' => WorkflowTache::with('sysColor')->orderBy('ordre')->get(),
            'formateurs' => $this->formateurService->allForSelect(),
            'etatRealisationTachePermissions' => $this->buildEntityPermissions('etatRealisationTache'),
            'presences' => $this->presenceService->allForSelect(),
            'realisationTaches' => $this->realisationTacheService->allForSelect(),
            'presenceTacheAbsencePermissions' => $this->buildEntityPermissions('presenceTacheAbsence'),
            'roles' => $this->roleService->allForSelect(),
            'widgetPermissions' => $this->buildEntityPermissions('widget'),
            'workflowTachePermissions' => $this->buildEntityPermissions('workflowTache'),
            'sysColors' => $this->sysColorService->allForSelect(),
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
