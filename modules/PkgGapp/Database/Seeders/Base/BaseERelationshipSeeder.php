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
use Modules\PkgGapp\Models\ERelationship;
use Modules\PkgGapp\Services\ERelationshipService;


class BaseERelationshipSeeder extends Seeder
{
    public static int $order = 39;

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
        $filePath = base_path("modules/PkgGapp/Database/data/eRelationships.csv");
        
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

        $eRelationshipService = new ERelationshipService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $source_e_model_id = null;
                if (!empty($row["source_e_model_reference"])) {
                    $source_e_model_id = \Modules\PkgGapp\Models\EModel::where('reference', $row["e_model_reference"])
                        ->value('id');
                }
                $target_e_model_id = null;
                if (!empty($row["target_e_model_reference"])) {
                    $target_e_model_id = \Modules\PkgGapp\Models\EModel::where('reference', $row["e_model_reference"])
                        ->value('id');
                }


                $eRelationshipData = [
                        'name' => isset($row['name']) && $row['name'] !== '' ? $row['name'] : null,
                        'type' => isset($row['type']) && $row['type'] !== '' ? $row['type'] : null,
                        'source_e_model_id' => $source_e_model_id,
                        'target_e_model_id' => $target_e_model_id,
                        'cascade_on_delete' => isset($row['cascade_on_delete']) && $row['cascade_on_delete'] !== '' ? (bool) $row['cascade_on_delete'] : false,
                        'is_cascade' => isset($row['is_cascade']) && $row['is_cascade'] !== '' ? (bool) $row['is_cascade'] : false,
                        'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                        'column_name' => isset($row['column_name']) && $row['column_name'] !== '' ? $row['column_name'] : null,
                        'referenced_table' => isset($row['referenced_table']) && $row['referenced_table'] !== '' ? $row['referenced_table'] : null,
                        'referenced_column' => isset($row['referenced_column']) && $row['referenced_column'] !== '' ? $row['referenced_column'] : null,
                        'through' => isset($row['through']) && $row['through'] !== '' ? $row['through'] : null,
                        'with_column' => isset($row['with_column']) && $row['with_column'] !== '' ? $row['with_column'] : null,
                        'morph_name' => isset($row['morph_name']) && $row['morph_name'] !== '' ? $row['morph_name'] : null,
                    'reference' => $row['reference'] ?? null,
                ];

                $eRelationship = null;
                if (!empty($row["reference"])) {
                    $eRelationship = $eRelationshipService->updateOrCreate(["reference" => $row["reference"]], $eRelationshipData);
                } else {
                    $eRelationship = $eRelationshipService->create($eRelationshipData);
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
        $controllerName = 'ERelationshipController';
        $controllerBaseName = 'eRelationship';
        $domainName = 'ERelationship';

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
