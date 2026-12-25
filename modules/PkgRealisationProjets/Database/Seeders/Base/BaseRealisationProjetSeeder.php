<?php
// Gapp v3



namespace Modules\PkgRealisationProjets\Database\Seeders\Base;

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
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;


class BaseRealisationProjetSeeder extends Seeder
{
    public static int $order = 45;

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
        $filePath = base_path("modules/PkgRealisationProjets/Database/data/realisationProjets.csv");
        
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

        $realisationProjetService = new RealisationProjetService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $affectation_projet_id = null;
                if (!empty($row["affectation_projet_reference"])) {
                    $affectation_projet_id = \Modules\PkgRealisationProjets\Models\AffectationProjet::where('reference', $row["affectation_projet_reference"])
                        ->value('id');
                }
                $apprenant_id = null;
                if (!empty($row["apprenant_reference"])) {
                    $apprenant_id = \Modules\PkgApprenants\Models\Apprenant::where('reference', $row["apprenant_reference"])
                        ->value('id');
                }
                $etats_realisation_projet_id = null;
                if (!empty($row["etats_realisation_projet_reference"])) {
                    $etats_realisation_projet_id = \Modules\PkgRealisationProjets\Models\EtatsRealisationProjet::where('reference', $row["etats_realisation_projet_reference"])
                        ->value('id');
                }


                $realisationProjetData = [
                        'affectation_projet_id' => $affectation_projet_id,
                        'apprenant_id' => $apprenant_id,
                        'etats_realisation_projet_id' => $etats_realisation_projet_id,
                        'cache_date_premiere_soumission' => isset($row['cache_date_premiere_soumission']) && $row['cache_date_premiere_soumission'] !== '' ? $row['cache_date_premiere_soumission'] : null,
                        'progression_validation_cache' => isset($row['progression_validation_cache']) && $row['progression_validation_cache'] !== '' ? $row['progression_validation_cache'] : null,
                        'cache_date_lancement' => isset($row['cache_date_lancement']) && $row['cache_date_lancement'] !== '' ? $row['cache_date_lancement'] : null,
                        'note_cache' => isset($row['note_cache']) && $row['note_cache'] !== '' ? $row['note_cache'] : null,
                        'date_debut' => isset($row['date_debut']) && $row['date_debut'] !== '' ? $row['date_debut'] : null,
                        'cache_nombre_tentatives_prototype' => isset($row['cache_nombre_tentatives_prototype']) && $row['cache_nombre_tentatives_prototype'] !== '' ? $row['cache_nombre_tentatives_prototype'] : null,
                        'date_fin' => isset($row['date_fin']) && $row['date_fin'] !== '' ? $row['date_fin'] : null,
                        'cache_est_valide_prototype_premier_essai' => isset($row['cache_est_valide_prototype_premier_essai']) && $row['cache_est_valide_prototype_premier_essai'] !== '' ? (bool) $row['cache_est_valide_prototype_premier_essai'] : false,
                        'cache_date_validation_prototype' => isset($row['cache_date_validation_prototype']) && $row['cache_date_validation_prototype'] !== '' ? $row['cache_date_validation_prototype'] : null,
                        'bareme_cache' => isset($row['bareme_cache']) && $row['bareme_cache'] !== '' ? $row['bareme_cache'] : null,
                        'progression_execution_cache' => isset($row['progression_execution_cache']) && $row['progression_execution_cache'] !== '' ? $row['progression_execution_cache'] : null,
                        'rapport' => isset($row['rapport']) && $row['rapport'] !== '' ? $row['rapport'] : null,
                    'reference' => $row['reference'] ?? null,
                ];

                $realisationProjet = null;
                if (!empty($row["reference"])) {
                    $realisationProjet = $realisationProjetService->updateOrCreate(["reference" => $row["reference"]], $realisationProjetData);
                } else {
                    $realisationProjet = $realisationProjetService->create($realisationProjetData);
                }
            }
        }

        fclose($csvFile);
    }



    public function addDefaultControllerDomainFeatures(): void
    {
        // Trouver dynamiquement le module SysModule par son slug
        $moduleSlug = 'PkgRealisationProjets'; // Slug du module
        $sysModule = SysModule::where('slug', $moduleSlug)->first();

        if (!$sysModule) {
            // résoudre le problème de l'ordre de chargement entre Role et SysModule
            $sysModuleSeeder =  new SysModuleSeeder();
            $sysModuleSeeder->seedFromCsv();
            $sysModule = SysModule::where('slug', $moduleSlug)->first();
        }

        // Configuration unique pour ce contrôleur et domaine
        $controllerName = 'RealisationProjetController';
        $controllerBaseName = 'realisationProjet';
        $domainName = 'RealisationProjet';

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
