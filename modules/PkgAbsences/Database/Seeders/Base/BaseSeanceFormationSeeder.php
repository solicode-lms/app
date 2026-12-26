<?php
// Gapp v3



namespace Modules\PkgAbsences\Database\Seeders\Base;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Database\Seeders\SysModuleSeeder;
use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;


class BaseSeanceFormationSeeder extends Seeder
{
    public static int $order = 121;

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
        $filePath = base_path("modules/PkgAbsences/Database/data/seanceFormations.csv");
        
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

        $seanceFormationService = new SeanceFormationService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $seance_planning_id = null;
                if (!empty($row["seance_planning_reference"])) {
                    $seance_planning_id = \Modules\PkgAbsences\Models\SeancePlanning::where('reference', $row["seance_planning_reference"])
                        ->value('id');
                }


                $seanceFormationData = [
                        'seance_planning_id' => $seance_planning_id,
                        'date_seance' => isset($row['date_seance']) && $row['date_seance'] !== '' ? $row['date_seance'] : null,
                        'remarque' => isset($row['remarque']) && $row['remarque'] !== '' ? $row['remarque'] : null,
                        'est_cloturee' => isset($row['est_cloturee']) && $row['est_cloturee'] !== '' ? (bool) $row['est_cloturee'] : false,
                        'forcer_confirmation_apprenant' => isset($row['forcer_confirmation_apprenant']) && $row['forcer_confirmation_apprenant'] !== '' ? (bool) $row['forcer_confirmation_apprenant'] : false,
                        'est_creee_automatiquement' => isset($row['est_creee_automatiquement']) && $row['est_creee_automatiquement'] !== '' ? (bool) $row['est_creee_automatiquement'] : false,
                    'reference' => $row['reference'] ?? null,
                ];

                $seanceFormation = null;
                if (!empty($row["reference"])) {
                    $seanceFormation = $seanceFormationService->updateOrCreate(["reference" => $row["reference"]], $seanceFormationData);
                } else {
                    $seanceFormation = $seanceFormationService->create($seanceFormationData);
                }
            }
        }

        fclose($csvFile);
    }



    public function addDefaultControllerDomainFeatures(): void
    {
        // Trouver dynamiquement le module SysModule par son slug
        $moduleSlug = 'PkgAbsences'; // Slug du module
        $sysModule = SysModule::where('slug', $moduleSlug)->first();

        if (!$sysModule) {
            // résoudre le problème de l'ordre de chargement entre Role et SysModule
            $sysModuleSeeder =  new SysModuleSeeder();
            $sysModuleSeeder->seedFromCsv();
            $sysModule = SysModule::where('slug', $moduleSlug)->first();
        }

        // Configuration unique pour ce contrôleur et domaine
        $controllerName = 'SeanceFormationController';
        $controllerBaseName = 'seanceFormation';
        $domainName = 'SeanceFormation';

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
