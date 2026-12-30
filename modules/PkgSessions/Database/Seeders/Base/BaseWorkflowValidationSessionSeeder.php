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
use Modules\PkgSessions\Models\WorkflowValidationSession;
use Modules\PkgSessions\Services\WorkflowValidationSessionService;


class BaseWorkflowValidationSessionSeeder extends Seeder
{
    public static int $order = 90;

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
        $filePath = base_path("modules/PkgSessions/Database/data/workflowValidationSessions.csv");
        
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

        $workflowValidationSessionService = new WorkflowValidationSessionService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $propose_par_user_id = null;
                if (!empty($row["propose_par_user_reference"])) {
                    $propose_par_user_id = \Modules\PkgAutorisation\Models\User::where('reference', $row["user_reference"])
                        ->value('id');
                }


                $workflowValidationSessionData = [
                        'ordre' => isset($row['ordre']) && $row['ordre'] !== '' ? $row['ordre'] : null,
                        'code' => isset($row['code']) && $row['code'] !== '' ? $row['code'] : null,
                        'titre' => isset($row['titre']) && $row['titre'] !== '' ? $row['titre'] : null,
                        'cible' => isset($row['cible']) && $row['cible'] !== '' ? $row['cible'] : null,
                        'roles_autorises' => isset($row['roles_autorises']) && $row['roles_autorises'] !== '' ? $row['roles_autorises'] : null,
                        'is_obligatoire_affectation' => isset($row['is_obligatoire_affectation']) && $row['is_obligatoire_affectation'] !== '' ? (bool) $row['is_obligatoire_affectation'] : false,
                        'statut_proposition' => isset($row['statut_proposition']) && $row['statut_proposition'] !== '' ? $row['statut_proposition'] : null,
                        'is_active' => isset($row['is_active']) && $row['is_active'] !== '' ? (bool) $row['is_active'] : false,
                        'propose_par_user_id' => $propose_par_user_id,
                        'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                    'reference' => $row['reference'] ?? null,
                ];

                $workflowValidationSession = null;
                if (!empty($row["reference"])) {
                    $workflowValidationSession = $workflowValidationSessionService->updateOrCreate(["reference" => $row["reference"]], $workflowValidationSessionData);
                } else {
                    $workflowValidationSession = $workflowValidationSessionService->create($workflowValidationSessionData);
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
        $controllerName = 'WorkflowValidationSessionController';
        $controllerBaseName = 'workflowValidationSession';
        $domainName = 'WorkflowValidationSession';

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
