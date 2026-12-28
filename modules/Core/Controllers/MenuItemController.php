<?php

namespace Modules\Core\Controllers;

use Illuminate\Http\Request;
use Modules\Core\Controllers\Base\BaseMenuItemController;
use Modules\Core\Menus\MenuRegistry;
use Modules\Core\Models\MenuItem;
use Modules\Core\Models\SysModule;
use Modules\PkgAutorisation\Models\Role;

/**
 * Contrôleur applicatif MenuItem — actions métier de gestion des menus par rôle.
 *
 * @gapp-version V3
 */
class MenuItemController extends BaseMenuItemController
{
    protected array $filterableFields = ['role_id', 'parent_id', 'is_active', 'sys_module_id'];

    protected array $nullableFields = [
        'parent_id',
        'sys_module_id',
        'route_name',
        'route_params',
        'url_pattern',
        'permission_name',
        'ordre',
        'reference',
    ];

    protected array $defaultFormValues = [
        'role_id' => '',
        'parent_id' => '',
        'sys_module_id' => '',
        'label' => '',
        'icon' => 'fas fa-circle',
        'route_name' => '',
        'route_params' => '',
        'url_pattern' => '',
        'permission_name' => '',
        'ordre' => 100,
        'is_active' => true,
        'is_custom' => true,
        'reference' => '',
    ];

    /**
     * Initialise ou synchronise les menus depuis `MenuRegistry` (ou génère ceux d'un rôle personnalisé).
     *
     * @DynamicPermissionIgnore
     */
    public function syncFromCode(Request $request)
    {
        $this->authorizeAction('create');

        $validated = $request->validate([
            'role_id' => 'nullable|integer|exists:roles,id',
            'reset_custom' => 'nullable|boolean',
        ]);

        $resetCustom = (bool) ($validated['reset_custom'] ?? false);
        if ($resetCustom) {
            $this->authorizeAction('update');
        }

        /** @var Role|null $onlyRole */
        $onlyRole = !empty($validated['role_id'])
            ? Role::findOrFail((int) $validated['role_id'])
            : null;

        $summary = $this->menuItemService->initializeMenus($onlyRole, $resetCustom);

        if ($resetCustom) {
            $message = $onlyRole !== null
                ? __("Menu d'origine rétabli pour :role (:created ajouté(s), :updated actualisé(s)).", [
                    'role' => $onlyRole->name,
                    'created' => $summary['created'],
                    'updated' => $summary['updated'],
                ])
                : __("Menus d'origine rétablis pour tous les rôles (:created ajouté(s), :updated actualisé(s)).", [
                    'created' => $summary['created'],
                    'updated' => $summary['updated'],
                ]);
        } else {
            $message = $onlyRole !== null
                ? __('Menus initialisés pour :role (:created ajouté(s), :updated actualisé(s)).', [
                    'role' => $onlyRole->name,
                    'created' => $summary['created'],
                    'updated' => $summary['updated'],
                ])
                : __('Menus initialisés pour tous les rôles (:created ajouté(s), :updated actualisé(s)).', [
                    'created' => $summary['created'],
                    'updated' => $summary['updated'],
                ]);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'summary' => $summary,
        ]);
    }

    /**
     * Génère automatiquement les menus manquants pour un rôle donné depuis ses permissions `index-*`.
     *
     * @DynamicPermissionIgnore
     */
    public function generateForRole(Request $request)
    {
        $this->authorizeAction('create');

        $validated = $request->validate([
            'role_id' => 'required|integer|exists:roles,id',
        ]);

        /** @var Role $role */
        $role = Role::findOrFail((int) $validated['role_id']);
        $created = $this->menuItemService->generateForRole($role);

        $message = MenuRegistry::hasExplicitDefinition($role->name)
            ? __('Écrans mis à jour pour :role (:created ajouté(s) en masqué).', [
                'role' => $role->name,
                'created' => $created,
            ])
            : __('Écrans mis à jour pour :role (:created ajouté(s)).', [
                'role' => $role->name,
                'created' => $created,
            ]);

        return response()->json([
            'success' => true,
            'message' => $message,
            'created' => $created,
        ]);
    }

    /**
     * Réinitialise les menus d'un rôle défini dans `MenuRegistry` vers son état d'origine.
     *
     * @DynamicPermissionIgnore
     */
    public function resetForRole(Request $request)
    {
        $this->authorizeAction('update');

        $validated = $request->validate([
            'role_id' => 'required|integer|exists:roles,id',
        ]);

        /** @var Role $role */
        $role = Role::findOrFail((int) $validated['role_id']);
        $summary = $this->menuItemService->resetRoleFromCode($role);

        return response()->json([
            'success' => true,
            'message' => __("Menu d'origine rétabli pour :role.", [
                'role' => $role->name,
            ]),
            'summary' => $summary,
        ]);
    }

    /**
     * Persiste le nouvel ordre suite au glisser-déposer dans `dataGrid`.
     *
     * @DynamicPermissionIgnore
     */
    public function reorder(Request $request)
    {
        $this->authorizeAction('update');

        $validated = $request->validate([
            'ordered_keys' => 'required|array|min:1',
            'ordered_keys.*' => 'integer|exists:menu_items,id',
        ]);

        $this->menuItemService->reorderByIds($validated['ordered_keys']);

        return response()->json([
            'success' => true,
            'message' => __('Ordre des menus mis à jour.'),
        ]);
    }

    protected function prepareMutationPayload(array $validatedData): array
    {
        $payload = $this->normalizeNullableFields($validatedData, $this->nullableFields);

        foreach ($this->booleanFields as $booleanField) {
            if (array_key_exists($booleanField, $payload)) {
                $payload[$booleanField] = (bool) $payload[$booleanField];
            }
        }

        return $payload;
    }

    protected function indexViewData(): array
    {
        return [
            'roles' => Role::query()->orderBy('name')->get(),
            'parents' => MenuItem::query()
                ->select(['id', 'role_id', 'parent_id', 'label', 'ordre'])
                ->with('role:id,name')
                ->whereNull('parent_id')
                ->orderBy('role_id')
                ->orderBy('ordre')
                ->get(),
            'sysModules' => SysModule::with('sysColor')->orderBy('ordre')->get(),
            'explicitRoleNames' => array_keys(MenuRegistry::all()),
            'reorderUrl' => route('menuItems.reorder'),
        ];
    }
}
