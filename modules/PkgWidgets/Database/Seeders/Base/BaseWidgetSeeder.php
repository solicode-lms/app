<?php
// Gapp v3

namespace Modules\PkgWidgets\Database\Seeders\Base;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Core\Database\Seeders\SysModuleSeeder;
use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgWidgets\Services\WidgetService;

/**
 * Seeder de base généré par Gapp pour l'entité Widget.
 *
 * @gapp-version V3
 */
class BaseWidgetSeeder extends Seeder
{
    public static int $order = 31;

    protected array $featurePermissions = [
        'Afficher' => ['show', 'getData'],
        'Lecture' => ['index', 'show', 'getData'],
        'Édition sans Ajouter' => ['index', 'show', 'edit', 'update', 'dataCalcul', 'getData'],
        'Édition ' => ['index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'dataCalcul', 'getData'],
        'Extraction' => ['import', 'export'],
        'Import' => ['import'],
        'Export' => ['export'],
    ];

    public function run(): void
    {
        $this->seedFromCsv();
        $this->addDefaultControllerDomainFeatures();
    }

    public function seedFromCsv(): void
    {
        app(WidgetService::class)->syncFromRegistry();
    }

    public function addDefaultControllerDomainFeatures(): void
    {
        $moduleSlug = 'PkgWidgets';
        $sysModule = SysModule::where('slug', $moduleSlug)->first();

        if (!$sysModule) {
            (new SysModuleSeeder())->seedFromCsv();
            $sysModule = SysModule::where('slug', $moduleSlug)->first();
        }

        $controllerName = 'WidgetController';
        $controllerBaseName = 'widget';
        $domainName = 'Widget';

        $sysController = SysController::firstOrCreate(
            ['name' => $controllerName],
            [
                'slug' => Str::slug($controllerName),
                'description' => "Controller for $domainName",
                'sys_module_id' => $sysModule->id,
            ]
        );

        $featureDomain = FeatureDomain::firstOrCreate(
            ['slug' => Str::slug($domainName)],
            [
                'name' => $domainName,
                'description' => "Gestion des $domainName",
                'sys_module_id' => $sysModule->id,
            ]
        );

        foreach ($this->featurePermissions as $featureName => $actions) {
            $feature = Feature::firstOrCreate(
                ['name' => "$domainName - $featureName"],
                [
                    'description' => "Feature $featureName for $domainName",
                    'feature_domain_id' => $featureDomain->id,
                ]
            );

            $permissionIds = [];
            foreach ($actions as $action) {
                $permission = Permission::firstOrCreate(
                    ['name' => "$action-$controllerBaseName"],
                    [
                        'guard_name' => 'web',
                        'controller_id' => $sysController->id,
                    ]
                );
                $permissionIds[] = $permission->id;
            }

            $feature->permissions()->syncWithoutDetaching($permissionIds);
        }
    }
}
