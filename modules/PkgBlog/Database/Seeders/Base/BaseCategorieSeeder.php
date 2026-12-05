<?php
// Gapp v3

namespace Modules\PkgBlog\Database\Seeders\Base;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Modules\Core\Database\Seeders\SysModuleSeeder;
use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgBlog\Services\CategorieService;

class BaseCategorieSeeder extends Seeder
{
    public static int $order = 128;

    /**
     * Permissions V3 associées à chaque fonctionnalité par défaut.
     *
     * @var array<string, array<int, string>>
     */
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
        $this->seedFromCsv();
        $this->addDefaultControllerDomainFeatures();
    }

    public function seedFromCsv(): void
    {
        $filePath = base_path('modules/PkgBlog/Database/data/categories.csv');

        if (!file_exists($filePath) || filesize($filePath) === 0) {
            return;
        }

        $csvFile = fopen($filePath, 'r');
        if (!$csvFile) {
            return;
        }

        $headers = fgetcsv($csvFile);
        if (!$headers) {
            fclose($csvFile);

            return;
        }

        $categorieService = new CategorieService();

        while (($data = fgetcsv($csvFile)) !== false) {
            if (count($data) !== count($headers)) {
                continue;
            }

            $row = array_combine($headers, $data);
            if (!$row) {
                continue;
            }

            $categorieData = [
                'nom' => isset($row['nom']) && $row['nom'] !== '' ? $row['nom'] : null,
                'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                'reference' => $row['reference'] ?? null,
            ];

            if (!empty($row['reference'])) {
                $categorieService->updateOrCreate(['reference' => $row['reference']], $categorieData);
            } else {
                $categorieService->create($categorieData);
            }
        }

        fclose($csvFile);
    }

    public function addDefaultControllerDomainFeatures(): void
    {
        $moduleSlug = 'PkgBlog';
        $sysModule = SysModule::where('slug', $moduleSlug)->first();

        if (!$sysModule) {
            $sysModuleSeeder = new SysModuleSeeder();
            $sysModuleSeeder->seedFromCsv();
            $sysModule = SysModule::where('slug', $moduleSlug)->first();
        }

        $controllerName = 'CategorieController';
        $controllerBaseName = 'categorie';
        $domainName = 'Categorie';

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
