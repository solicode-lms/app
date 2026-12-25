<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\App\Exports\WorkflowTacheExport;
use Modules\PkgRealisationTache\App\Imports\WorkflowTacheImport;
use Modules\PkgRealisationTache\App\Requests\WorkflowTacheRequest;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\WorkflowTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité WorkflowTache.
 *
 * @gapp-version V3
 */
class BaseWorkflowTacheController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'workflowTache';
    protected string $viewPrefix = 'PkgRealisationTache::workflowTache';
    protected string $routePrefix = 'workflowTaches';
    protected string $bulkIdsKey = 'workflowTache_ids';
    protected string $formRequestClass = WorkflowTacheRequest::class;
    protected string $singularTranslationKey = 'PkgRealisationTache::workflowTache.singular';
    protected string $pluralTranslationKey = 'PkgRealisationTache::workflowTache.plural';

    protected array $filterableFields = ['sys_color_id'];
    protected array $nullableFields = ['ordre', 'description', 'sys_color_id'];
    protected array $booleanFields = ['is_editable_only_by_formateur'];
    protected array $defaultFormValues = [
        'ordre' => '',
        'code' => '',
        'titre' => '',
        'description' => '',
        'is_editable_only_by_formateur' => false,
        'sys_color_id' => '',
    ];

    protected ?string $exportClass = WorkflowTacheExport::class;
    protected ?string $importClass = WorkflowTacheImport::class;

    protected WorkflowTacheService $workflowTacheService;
    protected SysColorService $sysColorService;
    protected FormateurService $formateurService;
    protected PresenceService $presenceService;
    protected RealisationTacheService $realisationTacheService;

    /**
     * Initialise les services nécessaires à l'entité WorkflowTache et à ses sélecteurs relationnels.
     */
    public function __construct(
        WorkflowTacheService $workflowTacheService,
        SysColorService $sysColorService,
        FormateurService $formateurService,
        PresenceService $presenceService,
        RealisationTacheService $realisationTacheService
    ) {
        parent::__construct();
        $this->service = $workflowTacheService;
        $this->workflowTacheService = $workflowTacheService;
        $this->sysColorService = $sysColorService;
        $this->formateurService = $formateurService;
        $this->presenceService = $presenceService;
        $this->realisationTacheService = $realisationTacheService;
    }

    /**
     * Crée un(e) workflowTache validé(e) par `WorkflowTacheRequest` via `CrudController::handleStore()`.
     */
    public function store(WorkflowTacheRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) workflowTache validé(e) par `WorkflowTacheRequest` via `CrudController::handleUpdate()`.
     */
    public function update(WorkflowTacheRequest $request, string $id)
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
            'workflowTaches' => WorkflowTache::with('sysColor')->orderBy('ordre')->get(),
            'formateurs' => $this->formateurService->all(),
            'etatRealisationTachePermissions' => $this->buildEntityPermissions('etatRealisationTache'),
            'presences' => $this->presenceService->all(),
            'realisationTaches' => $this->realisationTacheService->all(),
            'ancienEtatRealisationTaches' => EtatRealisationTache::with('sysColor')->orderBy('ordre')->get(),
            'presenceTacheAbsencePermissions' => $this->buildEntityPermissions('presenceTacheAbsence'),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->workflowTacheService->getRelationsSummary($item);
    }
}
