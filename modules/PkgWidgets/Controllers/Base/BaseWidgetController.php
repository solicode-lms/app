<?php
// Gapp v3



namespace Modules\PkgWidgets\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Models\SysModel;
use Modules\Core\Services\SysColorService;
use Modules\Core\Services\SysModelService;
use Modules\PkgAutorisation\Services\RoleService;
use Modules\PkgWidgets\App\Exports\WidgetExport;
use Modules\PkgWidgets\App\Imports\WidgetImport;
use Modules\PkgWidgets\App\Requests\WidgetRequest;
use Modules\PkgWidgets\Services\WidgetService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Widget.
 *
 * @gapp-version V3
 */
class BaseWidgetController extends CrudController
{
    protected string $entitySlug = 'widget';
    protected string $viewPrefix = 'PkgWidgets::widget';
    protected string $routePrefix = 'widgets';
    protected string $bulkIdsKey = 'widget_ids';
    protected string $formRequestClass = WidgetRequest::class;
    protected string $singularTranslationKey = 'PkgWidgets::widget.singular';
    protected string $pluralTranslationKey = 'PkgWidgets::widget.plural';

    protected array $filterableFields = ['role_id', 'model_id', 'sys_color_id'];
    protected array $nullableFields = ['ordre', 'icon', 'label', 'definition_metier', 'model_id', 'formule_label', 'section', 'sys_color_id'];
    protected array $booleanFields = ['is_default_visible'];
    protected array $defaultFormValues = [
        'ordre' => '',
        'icon' => '',
        'name' => '',
        'label' => '',
        'definition_metier' => '',
        'type' => '',
        'model_id' => '',
        'formule_label' => '',
        'section' => '',
        'is_default_visible' => false,
        'sys_color_id' => '',
        'roles' => [],
    ];

    protected ?string $exportClass = WidgetExport::class;
    protected ?string $importClass = WidgetImport::class;

    protected WidgetService $widgetService;
    protected SysModelService $sysModelService;
    protected SysColorService $sysColorService;
    protected RoleService $roleService;

    /**
     * Initialise les services nécessaires à l'entité Widget et à ses sélecteurs relationnels.
     */
    public function __construct(
        WidgetService $widgetService,
        SysModelService $sysModelService,
        SysColorService $sysColorService,
        RoleService $roleService
    ) {
        parent::__construct();
        $this->service = $widgetService;
        $this->widgetService = $widgetService;
        $this->sysModelService = $sysModelService;
        $this->sysColorService = $sysColorService;
        $this->roleService = $roleService;
    }

    /**
     * Crée un(e) widget validé(e) par `WidgetRequest` via `CrudController::handleStore()`.
     */
    public function store(WidgetRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) widget validé(e) par `WidgetRequest` via `CrudController::handleUpdate()`.
     */
    public function update(WidgetRequest $request, string $id)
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
            'models' => SysModel::with('sysColor')->get(),
            'sysColors' => $this->sysColorService->all(),
            'roles' => $this->roleService->all(),
        ];
    }

    /**
     * Retourne le résumé des relations HasMany pour la modale Détail.
     *
     * @return array<string, mixed>
     */
    protected function showRelations($item): array
    {
        return $this->widgetService->getRelationsSummary($item);
    }
}
