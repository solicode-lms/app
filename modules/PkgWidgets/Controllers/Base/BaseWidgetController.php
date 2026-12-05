<?php
// Gapp v3

namespace Modules\PkgWidgets\Controllers\Base;

use Illuminate\Http\Request;
use Modules\Core\Controllers\Base\CrudController;
use Modules\Core\Models\SysColor;
use Modules\Core\Models\SysModel;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgWidgets\App\Exports\WidgetExport;
use Modules\PkgWidgets\App\Imports\WidgetImport;
use Modules\PkgWidgets\App\Requests\WidgetRequest;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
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

    protected array $filterableFields = ['section', 'type', 'sys_color_id', 'model_id'];
    protected array $nullableFields = ['label', 'section', 'icon', 'model_id', 'sys_color_id', 'color', 'reference'];
    protected array $booleanFields = ['is_default_visible'];
    protected array $defaultFormValues = [
        'ordre' => 10,
        'icon' => 'fas fa-chart-pie',
        'name' => '',
        'label' => '',
        'type' => 'card',
        'section' => 'kpi',
        'is_default_visible' => true,
        'model_id' => '',
        'sys_color_id' => '',
        'reference' => '',
        'roles' => [],
    ];

    protected ?string $exportClass = WidgetExport::class;
    protected ?string $importClass = WidgetImport::class;

    protected WidgetService $widgetService;

    public function __construct(WidgetService $widgetService)
    {
        parent::__construct();
        $this->service = $widgetService;
        $this->widgetService = $widgetService;
    }

    public function store(WidgetRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    public function update(WidgetRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }

    /**
     * Synchronise les widgets manquants depuis les classes PHP de `WidgetRegistry` sans CSV manuel.
     *
     * @DynamicPermissionIgnore
     */
    public function syncFromCode(Request $request)
    {
        $this->authorizeAction('create');
        $result = $this->widgetService->syncFromRegistry();

        return response()->json([
            'success' => true,
            'message' => __('Synchronisation terminée : :created créé(s), :existing déjà présent(s).', [
                'created' => $result['created'],
                'existing' => $result['existing'],
            ]),
            'summary' => $result,
        ]);
    }

    protected function indexViewData(): array
    {
        return [
            'typeOptions' => WidgetTypeEnum::options(),
            'sectionOptions' => WidgetSectionEnum::options(),
            'sysColors' => SysColor::orderBy('name')->get(),
            'sysModels' => SysModel::orderBy('name')->get(),
            'roles' => Role::orderBy('name')->get(),
        ];
    }

    protected function showRelations($item): array
    {
        return [
            'widgetUtilisateurs_count' => $item->widgetUtilisateurs()->count(),
        ];
    }
}
