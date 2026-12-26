<?php
// Gapp v3



namespace Modules\PkgApprentissage\Database\Seeders\Base;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Database\Seeders\SysModuleSeeder;
use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\PkgApprentissage\Models\RealisationUaPrototype;
use Modules\PkgApprentissage\Services\RealisationUaPrototypeService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;


class BaseRealisationUaPrototypeSeeder extends Seeder
{
    public static int $order = 85;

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
        $filePath = base_path("modules/PkgApprentissage/Database/data/realisationUaPrototypes.csv");
        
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

        $realisationUaPrototypeService = new RealisationUaPrototypeService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $realisation_tache_id = null;
                if (!empty($row["realisation_tache_reference"])) {
                    $realisation_tache_id = \Modules\PkgRealisationTache\Models\RealisationTache::where('reference', $row["realisation_tache_reference"])
                        ->value('id');
                }
                $realisation_ua_id = null;
                if (!empty($row["realisation_ua_reference"])) {
                    $realisation_ua_id = \Modules\PkgApprentissage\Models\RealisationUa::where('reference', $row["realisation_ua_reference"])
                        ->value('id');
                }


                $realisationUaPrototypeData = [
                        'realisation_tache_id' => $realisation_tache_id,
                        'realisation_ua_id' => $realisation_ua_id,
                        'bareme' => isset($row['bareme']) && $row['bareme'] !== '' ? $row['bareme'] : null,
                        'note' => isset($row['note']) && $row['note'] !== '' ? $row['note'] : null,
                        'remarque_formateur' => isset($row['remarque_formateur']) && $row['remarque_formateur'] !== '' ? $row['remarque_formateur'] : null,
                        'date_debut' => isset($row['date_debut']) && $row['date_debut'] !== '' ? $row['date_debut'] : null,
                        'date_fin' => isset($row['date_fin']) && $row['date_fin'] !== '' ? $row['date_fin'] : null,
                        'note_qcm' => isset($row['note_qcm']) && $row['note_qcm'] !== '' ? $row['note_qcm'] : null,
                        'barem_qcm' => isset($row['barem_qcm']) && $row['barem_qcm'] !== '' ? $row['barem_qcm'] : null,
                    'reference' => $row['reference'] ?? null,
                ];

                $realisationUaPrototype = null;
                if (!empty($row["reference"])) {
                    $realisationUaPrototype = $realisationUaPrototypeService->updateOrCreate(["reference" => $row["reference"]], $realisationUaPrototypeData);
                } else {
                    $realisationUaPrototype = $realisationUaPrototypeService->create($realisationUaPrototypeData);
                }
                if ($realisationUaPrototype && !empty($row["reponseQcms"])) {
                    $reponseQcmReferences = array_filter(array_map('trim', explode('|', $row["reponseQcms"])));
                    $reponseQcmIds = \Modules\PkgQcm\Models\ReponseQcm::whereIn('reference', $reponseQcmReferences)->pluck('id')->toArray();

                    if (!empty($reponseQcmIds)) {
                        $realisationUaPrototype->reponseQcms()->sync($reponseQcmIds);
                        $realisationUaPrototype->touch();
                    }
                }
            }
        }

        fclose($csvFile);
    }



    public function addDefaultControllerDomainFeatures(): void
    {
        // Trouver dynamiquement le module SysModule par son slug
        $moduleSlug = 'PkgApprentissage'; // Slug du module
        $sysModule = SysModule::where('slug', $moduleSlug)->first();

        if (!$sysModule) {
            // résoudre le problème de l'ordre de chargement entre Role et SysModule
            $sysModuleSeeder =  new SysModuleSeeder();
            $sysModuleSeeder->seedFromCsv();
            $sysModule = SysModule::where('slug', $moduleSlug)->first();
        }

        // Configuration unique pour ce contrôleur et domaine
        $controllerName = 'RealisationUaPrototypeController';
        $controllerBaseName = 'realisationUaPrototype';
        $domainName = 'RealisationUaPrototype';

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
