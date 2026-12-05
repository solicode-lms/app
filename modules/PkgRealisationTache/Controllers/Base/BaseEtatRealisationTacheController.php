<?php
// Gapp v3

namespace Modules\PkgRealisationTache\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\App\Exports\EtatRealisationTacheExport;
use Modules\PkgRealisationTache\App\Imports\EtatRealisationTacheImport;
use Modules\PkgRealisationTache\App\Requests\EtatRealisationTacheRequest;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\EtatRealisationTacheService;
use Modules\PkgRealisationTache\Services\WorkflowTacheService;

/**
 * Contrôleur de base généré par Gapp pour l'entité EtatRealisationTache.
 *
 * @gapp-version V3
 */
class BaseEtatRealisationTacheController extends CrudController
{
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
        'ordre' => 1,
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
    protected FormateurService $formateurService;
    protected SysColorService $sysColorService;
    protected WorkflowTacheService $workflowTacheService;

    /**
     * Initialise les services nécessaires à l'entité EtatRealisationTache et à ses sélecteurs relationnels.
     */
    public function __construct(
        EtatRealisationTacheService $etatRealisationTacheService,
        FormateurService $formateurService,
        SysColorService $sysColorService,
        WorkflowTacheService $workflowTacheService
    ) {
        parent::__construct();
        $this->service = $etatRealisationTacheService;
        $this->etatRealisationTacheService = $etatRealisationTacheService;
        $this->formateurService = $formateurService;
        $this->sysColorService = $sysColorService;
        $this->workflowTacheService = $workflowTacheService;
    }

    /**
     * Crée un état de réalisation validé par `EtatRealisationTacheRequest` via `CrudController::handleStore()`.
     */
    public function store(EtatRealisationTacheRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un état de réalisation validé par `EtatRealisationTacheRequest` via `CrudController::handleUpdate()`.
     */
    public function update(EtatRealisationTacheRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }

    /**
     * Fournit les collections relationnelles nécessaires aux sélecteurs couleur et modales.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return [
            'workflowTaches' => WorkflowTache::with('sysColor')->orderBy('ordre')->get(),
            'sysColors' => $this->sysColorService->all(),
            'formateurs' => $this->formateurService->all(),
        ];
    }

    /**
     * Expose les relations complémentaires affichées dans `entityDetailModal`.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return [
            'ancien_presence_tache_absences_count' => $item->ancienPresenceTacheAbsences()->count(),
        ];
    }
}
