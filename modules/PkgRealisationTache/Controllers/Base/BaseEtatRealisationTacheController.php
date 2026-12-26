<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\App\Exports\EtatRealisationTacheExport;
use Modules\PkgRealisationTache\App\Imports\EtatRealisationTacheImport;
use Modules\PkgRealisationTache\App\Requests\EtatRealisationTacheRequest;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\EtatRealisationTacheService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\WorkflowTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité EtatRealisationTache.
 *
 * @gapp-version V3
 */
class BaseEtatRealisationTacheController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'etatRealisationTache';
    protected string $viewPrefix = 'PkgRealisationTache::etatRealisationTache';
    protected string $routePrefix = 'etatRealisationTaches';
    protected string $bulkIdsKey = 'etatRealisationTache_ids';
    protected string $formRequestClass = EtatRealisationTacheRequest::class;
    protected string $singularTranslationKey = 'PkgRealisationTache::etatRealisationTache.singular';
    protected string $pluralTranslationKey = 'PkgRealisationTache::etatRealisationTache.plural';

    protected array $filterableFields = ['workflow_tache_id', 'sys_color_id', 'formateur_id'];
    protected array $nullableFields = ['description'];
    protected array $booleanFields = ['is_editable_only_by_formateur'];
    protected array $defaultFormValues = [
        'ordre' => '',
        'nom' => '',
        'workflow_tache_id' => '',
        'sys_color_id' => '',
        'is_editable_only_by_formateur' => false,
        'formateur_id' => '',
        'description' => '',
    ];

    protected ?string $exportClass = EtatRealisationTacheExport::class;
    protected ?string $importClass = EtatRealisationTacheImport::class;

    protected EtatRealisationTacheService $etatRealisationTacheService;
    protected WorkflowTacheService $workflowTacheService;
    protected SysColorService $sysColorService;
    protected FormateurService $formateurService;
    protected PresenceService $presenceService;
    protected RealisationTacheService $realisationTacheService;

    /**
     * Initialise les services nécessaires à l'entité EtatRealisationTache et à ses sélecteurs relationnels.
     */
    public function __construct(
        EtatRealisationTacheService $etatRealisationTacheService,
        WorkflowTacheService $workflowTacheService,
        SysColorService $sysColorService,
        FormateurService $formateurService,
        PresenceService $presenceService,
        RealisationTacheService $realisationTacheService
    ) {
        parent::__construct();
        $this->service = $etatRealisationTacheService;
        $this->etatRealisationTacheService = $etatRealisationTacheService;
        $this->workflowTacheService = $workflowTacheService;
        $this->sysColorService = $sysColorService;
        $this->formateurService = $formateurService;
        $this->presenceService = $presenceService;
        $this->realisationTacheService = $realisationTacheService;
    }

    /**
     * Crée un(e) etatRealisationTache validé(e) par `EtatRealisationTacheRequest` via `CrudController::handleStore()`.
     */
    public function store(EtatRealisationTacheRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) etatRealisationTache validé(e) par `EtatRealisationTacheRequest` via `CrudController::handleUpdate()`.
     */
    public function update(EtatRealisationTacheRequest $request, string $id)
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
            'workflowTaches' => WorkflowTache::with('sysColor')->orderBy('ordre')->get(),
            'sysColors' => $this->sysColorService->all(),
            'formateurs' => $this->formateurService->all(),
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
        return $this->etatRealisationTacheService->getRelationsSummary($item);
    }
}
