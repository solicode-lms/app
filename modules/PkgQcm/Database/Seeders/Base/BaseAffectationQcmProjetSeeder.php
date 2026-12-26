<?php
// Gapp v3



namespace Modules\PkgQcm\Database\Seeders\Base;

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
use Modules\PkgQcm\Models\AffectationQcmProjet;
use Modules\PkgQcm\Services\AffectationQcmProjetService;


class BaseAffectationQcmProjetSeeder extends Seeder
{
    public static int $order = 102;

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
        $filePath = base_path("modules/PkgQcm/Database/data/affectationQcmProjets.csv");
        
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

        $affectationQcmProjetService = new AffectationQcmProjetService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $qcm_id = null;
                if (!empty($row["qcm_reference"])) {
                    $qcm_id = \Modules\PkgQcm\Models\Qcm::where('reference', $row["qcm_reference"])
                        ->value('id');
                }
                $affectation_projet_id = null;
                if (!empty($row["affectation_projet_reference"])) {
                    $affectation_projet_id = \Modules\PkgRealisationProjets\Models\AffectationProjet::where('reference', $row["affectation_projet_reference"])
                        ->value('id');
                }


                $affectationQcmProjetData = [
                        'qcm_id' => $qcm_id,
                        'affectation_projet_id' => $affectation_projet_id,
                        'date_affectation' => isset($row['date_affectation']) && $row['date_affectation'] !== '' ? $row['date_affectation'] : null,
                        'saise_automatique_note_qcm' => isset($row['saise_automatique_note_qcm']) && $row['saise_automatique_note_qcm'] !== '' ? (bool) $row['saise_automatique_note_qcm'] : false,
                    'reference' => $row['reference'] ?? null,
                ];

                $affectationQcmProjet = null;
                if (!empty($row["reference"])) {
                    $affectationQcmProjet = $affectationQcmProjetService->updateOrCreate(["reference" => $row["reference"]], $affectationQcmProjetData);
                } else {
                    $affectationQcmProjet = $affectationQcmProjetService->create($affectationQcmProjetData);
                }
            }
        }

        fclose($csvFile);
    }



    public function addDefaultControllerDomainFeatures(): void
    {
        // Trouver dynamiquement le module SysModule par son slug
        $moduleSlug = 'PkgQcm'; // Slug du module
        $sysModule = SysModule::where('slug', $moduleSlug)->first();

        if (!$sysModule) {
            // résoudre le problème de l'ordre de chargement entre Role et SysModule
            $sysModuleSeeder =  new SysModuleSeeder();
            $sysModuleSeeder->seedFromCsv();
            $sysModule = SysModule::where('slug', $moduleSlug)->first();
        }

        // Configuration unique pour ce contrôleur et domaine
        $controllerName = 'AffectationQcmProjetController';
        $controllerBaseName = 'affectationQcmProjet';
        $domainName = 'AffectationQcmProjet';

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
