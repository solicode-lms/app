<?php
// Gapp v3



namespace Modules\PkgGapp\Database\Seeders\Base;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Database\Seeders\SysModuleSeeder;
use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Services\EDataFieldService;


class BaseEDataFieldSeeder extends Seeder
{
    public static int $order = 40;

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
        $filePath = base_path("modules/PkgGapp/Database/data/eDataFields.csv");
        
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

        $eDataFieldService = new EDataFieldService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $e_model_id = null;
                if (!empty($row["e_model_reference"])) {
                    $e_model_id = \Modules\PkgGapp\Models\EModel::where('reference', $row["e_model_reference"])
                        ->value('id');
                }
                $e_relationship_id = null;
                if (!empty($row["e_relationship_reference"])) {
                    $e_relationship_id = \Modules\PkgGapp\Models\ERelationship::where('reference', $row["e_relationship_reference"])
                        ->value('id');
                }


                $eDataFieldData = [
                        'name' => isset($row['name']) && $row['name'] !== '' ? $row['name'] : null,
                        'e_model_id' => $e_model_id,
                        'data_type' => isset($row['data_type']) && $row['data_type'] !== '' ? $row['data_type'] : null,
                        'default_value' => isset($row['default_value']) && $row['default_value'] !== '' ? $row['default_value'] : null,
                        'column_name' => isset($row['column_name']) && $row['column_name'] !== '' ? $row['column_name'] : null,
                        'e_relationship_id' => $e_relationship_id,
                        'field_order' => isset($row['field_order']) && $row['field_order'] !== '' ? $row['field_order'] : null,
                        'db_primaryKey' => isset($row['db_primaryKey']) && $row['db_primaryKey'] !== '' ? (bool) $row['db_primaryKey'] : false,
                        'db_nullable' => isset($row['db_nullable']) && $row['db_nullable'] !== '' ? (bool) $row['db_nullable'] : false,
                        'db_unique' => isset($row['db_unique']) && $row['db_unique'] !== '' ? (bool) $row['db_unique'] : false,
                        'calculable' => isset($row['calculable']) && $row['calculable'] !== '' ? (bool) $row['calculable'] : false,
                        'calculable_sql' => isset($row['calculable_sql']) && $row['calculable_sql'] !== '' ? $row['calculable_sql'] : null,
                        'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                    'reference' => $row['reference'] ?? null,
                ];

                $eDataField = null;
                if (!empty($row["reference"])) {
                    $eDataField = $eDataFieldService->updateOrCreate(["reference" => $row["reference"]], $eDataFieldData);
                } else {
                    $eDataField = $eDataFieldService->create($eDataFieldData);
                }
            }
        }

        fclose($csvFile);
    }



    public function addDefaultControllerDomainFeatures(): void
    {
        // Trouver dynamiquement le module SysModule par son slug
        $moduleSlug = 'PkgGapp'; // Slug du module
        $sysModule = SysModule::where('slug', $moduleSlug)->first();

        if (!$sysModule) {
            // résoudre le problème de l'ordre de chargement entre Role et SysModule
            $sysModuleSeeder =  new SysModuleSeeder();
            $sysModuleSeeder->seedFromCsv();
            $sysModule = SysModule::where('slug', $moduleSlug)->first();
        }

        // Configuration unique pour ce contrôleur et domaine
        $controllerName = 'EDataFieldController';
        $controllerBaseName = 'eDataField';
        $domainName = 'EDataField';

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
