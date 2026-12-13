<?php

namespace Modules\PkgWidgets\Controllers;

use Illuminate\Http\Request;
use Modules\PkgWidgets\Controllers\Base\BaseWidgetController;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;

class WidgetController extends BaseWidgetController
{
    protected array $filterableFields = ['section', 'type', 'sys_color_id', 'role_id', 'is_active'];
    protected array $nullableFields = ['ordre', 'icon', 'label', 'definition_metier', 'formule_label', 'section', 'sys_color_id', 'color', 'reference'];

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
            'message' => __('Initialisation terminée : :created nouveau(x) widget(s) ajouté(s), :existing déjà enregistré(s).', [
                'created' => $result['created'],
                'existing' => $result['existing'],
            ]),
            'summary' => $result,
        ]);
    }

    protected function indexViewData(): array
    {
        return [
            'models' => collect(),
            'sysColors' => $this->sysColorService->all(),
            'roles' => $this->roleService->all(),
            'typeOptions' => WidgetTypeEnum::options(),
            'sectionOptions' => WidgetSectionEnum::options(),
        ];
    }
}
