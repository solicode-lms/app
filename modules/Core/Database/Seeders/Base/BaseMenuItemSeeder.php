<?php
// Gapp v3



namespace Modules\Core\Database\Seeders\Base;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Database\Seeders\SysModuleSeeder;
use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\MenuItem;
use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\Core\Services\MenuItemService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;


class BaseMenuItemSeeder extends Seeder
{
    public static int $order = 130;

    // Permissions V3 spécifiques pour chaque type de fonctionnalité
    protected array $featurePermissions = [
            'Afficher' => ['show', 'getData'],
            'Lecture' => ['index', 'show', 'getData'],
            'Édition sans Ajouter' => ['index', 'show', 'edit', 'update', 'bulkUpdate', 'getData'],
            'Édition ' => ['index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'bulkUpdate', 'bulkDelete', 'getData'],
            'Extraction' => ['import', 'export'],
            'Import' => ['import'],
            'Export' => ['export'],

        ];

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

        // Ajouter le contrôleur, le domaine, les fonctionnalités et leurs permissions
        $this->addDefaultControllerDomainFeatures();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/Core/Database/data/menuItems.csv");
        
        if (!file_exists($filePath) || filesize($filePath) === 0) {
            return;
        }

        $csvFile = fopen($filePath, "r");
        if (!$csvFile) {
            return; 
        }

        // Lire la première ligne pour récupérer les noms des colonnes
        $headers = fgetcsv($csvFile);
        if (!$headers) {
            fclose($csvFile);
            return;
        }

        $menuItemService = new MenuItemService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $parent_id = null;
                if (!empty($row["parent_reference"])) {
                    $parent_id = \Modules\Core\Models\MenuItem::where('reference', $row["menu_item_reference"])
                        ->value('id');
                }
                $role_id = null;
                if (!empty($row["role_reference"])) {
                    $role_id = \Modules\PkgAutorisation\Models\Role::where('reference', $row["role_reference"])
                        ->value('id');
                }
                $sys_module_id = null;
                if (!empty($row["sys_module_reference"])) {
                    $sys_module_id = \Modules\Core\Models\SysModule::where('reference', $row["sys_module_reference"])
                        ->value('id');
                }


                $menuItemData = [
                        'parent_id' => $parent_id,
                        'ordre' => isset($row['ordre']) && $row['ordre'] !== '' ? $row['ordre'] : null,
                        'role_id' => $role_id,
                        'label' => isset($row['label']) && $row['label'] !== '' ? $row['label'] : null,
                        'icon' => isset($row['icon']) && $row['icon'] !== '' ? $row['icon'] : null,
                        'route_name' => isset($row['route_name']) && $row['route_name'] !== '' ? $row['route_name'] : null,
                        'permission_name' => isset($row['permission_name']) && $row['permission_name'] !== '' ? $row['permission_name'] : null,
                        'is_active' => isset($row['is_active']) && $row['is_active'] !== '' ? (bool) $row['is_active'] : false,
                        'sys_module_id' => $sys_module_id,
                        'url_pattern' => isset($row['url_pattern']) && $row['url_pattern'] !== '' ? $row['url_pattern'] : null,
                        'route_params' => isset($row['route_params']) && $row['route_params'] !== '' ? $row['route_params'] : null,
                        'is_custom' => isset($row['is_custom']) && $row['is_custom'] !== '' ? (bool) $row['is_custom'] : false,
                    'reference' => $row['reference'] ?? null,
                ];

                $menuItem = null;
                if (!empty($row["reference"])) {
                    $menuItem = $menuItemService->updateOrCreate(["reference" => $row["reference"]], $menuItemData);
                } else {
                    $menuItem = $menuItemService->create($menuItemData);
                }
            }
        }

        fclose($csvFile);
    }



    public function addDefaultControllerDomainFeatures(): void
    {
        // Trouver dynamiquement le module SysModule par son slug
        $moduleSlug = 'Core'; // Slug du module
        $sysModule = SysModule::where('slug', $moduleSlug)->first();

        if (!$sysModule) {
            // résoudre le problème de l'ordre de chargement entre Role et SysModule
            $sysModuleSeeder =  new SysModuleSeeder();
            $sysModuleSeeder->seedFromCsv();
            $sysModule = SysModule::where('slug', $moduleSlug)->first();
        }

        // Configuration unique pour ce contrôleur et domaine
        $controllerName = 'MenuItemController';
        $controllerBaseName = 'menuItem';
        $domainName = 'MenuItem';

        // Ajouter le contrôleur
        $sysController = SysController::firstOrCreate(
            ['name' => $controllerName],
            [
                'slug' => Str::slug($controllerName),
                'description' => "Controller for $domainName",
                'sys_module_id' => $sysModule->id,
            ]
        );

        // Ajouter le domaine
        $featureDomain = FeatureDomain::firstOrCreate(
            ['slug' => Str::slug($domainName)],
            [
                'name' => $domainName,
                'description' => "Gestion des $domainName",
                'sys_module_id' => $sysModule->id, // ID dynamique du module
                
            ]
        );

        // Ajouter les fonctionnalités principales
        foreach ($this->featurePermissions as $featureName => $actions) {
            $feature = Feature::firstOrCreate(
                ['name' => "$domainName - $featureName"],
                [
                    'description' => "Feature $featureName for $domainName",
                    'feature_domain_id' => $featureDomain->id,
                ]
            );

            // Ajouter les Permissions liées uniquement à la Feature
            $permissionIds = [];
            foreach ($actions as $action) {
                $permission = Permission::firstOrCreate(
                    ['name' => "$action-$controllerBaseName"],
                    [
                        'guard_name' => 'web',
                        'controller_id' => $sysController->id,
                    ]
                );

                // Collecter les IDs des Permissions pour les associer à la Feature
                $permissionIds[] = $permission->id;
            }

            // Associer les Permissions à la Feature via la table pivot
            $feature->permissions()->syncWithoutDetaching($permissionIds);
        }
    }
}
