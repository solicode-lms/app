<?php
// Gapp v3



namespace Modules\PkgSessions\Database\Seeders\Base;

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
use Modules\PkgSessions\Models\SessionValidation;
use Modules\PkgSessions\Services\SessionValidationService;


class BaseSessionValidationSeeder extends Seeder
{
    public static int $order = 91;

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
        $filePath = base_path("modules/PkgSessions/Database/data/sessionValidations.csv");
        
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

        $sessionValidationService = new SessionValidationService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $session_formation_id = null;
                if (!empty($row["session_formation_reference"])) {
                    $session_formation_id = \Modules\PkgSessions\Models\SessionFormation::where('reference', $row["session_formation_reference"])
                        ->value('id');
                }
                $workflow_validation_session_id = null;
                if (!empty($row["workflow_validation_session_reference"])) {
                    $workflow_validation_session_id = \Modules\PkgSessions\Models\WorkflowValidationSession::where('reference', $row["workflow_validation_session_reference"])
                        ->value('id');
                }
                $user_id = null;
                if (!empty($row["user_reference"])) {
                    $user_id = \Modules\PkgAutorisation\Models\User::where('reference', $row["user_reference"])
                        ->value('id');
                }


                $sessionValidationData = [
                        'session_formation_id' => $session_formation_id,
                        'workflow_validation_session_id' => $workflow_validation_session_id,
                        'user_id' => $user_id,
                        'validated_at' => isset($row['validated_at']) && $row['validated_at'] !== '' ? $row['validated_at'] : null,
                        'remarques' => isset($row['remarques']) && $row['remarques'] !== '' ? $row['remarques'] : null,
                    'reference' => $row['reference'] ?? null,
                ];

                $sessionValidation = null;
                if (!empty($row["reference"])) {
                    $sessionValidation = $sessionValidationService->updateOrCreate(["reference" => $row["reference"]], $sessionValidationData);
                } else {
                    $sessionValidation = $sessionValidationService->create($sessionValidationData);
                }
            }
        }

        fclose($csvFile);
    }



    public function addDefaultControllerDomainFeatures(): void
    {
        // Trouver dynamiquement le module SysModule par son slug
        $moduleSlug = 'PkgSessions'; // Slug du module
        $sysModule = SysModule::where('slug', $moduleSlug)->first();

        if (!$sysModule) {
            // résoudre le problème de l'ordre de chargement entre Role et SysModule
            $sysModuleSeeder =  new SysModuleSeeder();
            $sysModuleSeeder->seedFromCsv();
            $sysModule = SysModule::where('slug', $moduleSlug)->first();
        }

        // Configuration unique pour ce contrôleur et domaine
        $controllerName = 'SessionValidationController';
        $controllerBaseName = 'sessionValidation';
        $domainName = 'SessionValidation';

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
