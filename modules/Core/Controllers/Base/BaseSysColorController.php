<?php
// Gapp v3



namespace Modules\Core\Controllers\Base;

use Modules\Core\App\Exports\SysColorExport;
use Modules\Core\App\Imports\SysColorImport;
use Modules\Core\App\Requests\SysColorRequest;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Services\SysColorService;
use Modules\PkgAutorisation\Services\RoleService;
use Modules\PkgFormation\Services\FormateurService;
use Modules\PkgRealisationTache\Models\WorkflowTache;

/**
 * Contrôleur de base généré par Gapp pour l'entité SysColor.
 *
 * @gapp-version V3
 */
class BaseSysColorController extends CrudController
{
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
    protected FormateurService $formateurService;
    protected RoleService $roleService;

    /**
     * Initialise les services nécessaires à l'entité SysColor et à ses sélecteurs relationnels.
     */
    public function __construct(
        SysColorService $sysColorService,
        FormateurService $formateurService,
        RoleService $roleService
    ) {
        parent::__construct();
        $this->service = $sysColorService;
        $this->sysColorService = $sysColorService;
        $this->formateurService = $formateurService;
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
            'workflowTaches' => WorkflowTache::with('sysColor')->orderBy('ordre')->get(),
            'sysColors' => $this->sysColorService->all(),
            'formateurs' => $this->formateurService->all(),
            'etatRealisationTachePermissions' => $this->buildEntityPermissions('etatRealisationTache'),
            'roles' => $this->roleService->all(),
            'widgetPermissions' => $this->buildEntityPermissions('widget'),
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
