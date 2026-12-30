<?php
// TODO : utilisation de create de Service



namespace Modules\PkgApprenants\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Database\Seeders\SysModuleSeeder;
use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\PkgApprenants\Database\Seeders\Base\BaseApprenantKonosySeeder;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgApprenants\Models\ApprenantKonosy;
use Modules\PkgApprenants\Services\ApprenantKonosyService;

class ApprenantKonosySeeder extends BaseApprenantKonosySeeder
{
    public static int $order = 14;

    public function run(): void
    {
        $AdminRole = User::RESPONSABLE_FORMATION;
        $MembreRole = User::MEMBRE;

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

        // Ajouter le contrôleur, le domaine, les fonctionnalités et leurs permissions
        $this->addDefaultControllerDomainFeatures();

     }

    public function seedFromCsv(): void
    {
        $csvFile = fopen(base_path("modules/PkgApprenants/Database/data/apprenantKonosies.csv"), "r");
        $firstline = true;

        while (($data = fgetcsv($csvFile)) !== false) {
            if (!$firstline) {

              

                (new ApprenantKonosyService())->updateOrCreate(["MatriculeEtudiant" => $data[1] ], [
                    "MatriculeEtudiant" => $data[1] ,
                    "Nom" => $data[2] ,
                    "Prenom" => $data[3] ,
                    "Sexe" => $data[4] ,
                    "EtudiantActif" => $data[5] ,
                    "Diplome" => $data[6] ,
                    "Principale" => $data[7] ,
                    "LibelleLong" => $data[8] ,
                    "CodeDiplome" => $data[9] ,
                    "DateNaissance" => $data[14] ,
                    "DateInscription" => $data[17] ,
                    "LieuNaissance" => $data[19] ,
                    "CIN" => $data[21] ,
                    "NTelephone" => $data[22] ,
                    "Adresse" => $data[24] ,
                    "Nationalite" => $data[25] ,
                    "Nom_Arabe" => $data[27] ,
                    "Prenom_Arabe" => $data[28] ,
                    "NiveauScolaire" => $data[29] 
                ]);
            }
            $firstline = false;
        }

        fclose($csvFile);
    }

    public function addDefaultControllerDomainFeatures(): void
    {
        // Trouver dynamiquement le module SysModule par son slug
        $moduleSlug = 'PkgApprenants'; // Slug du module
        $sysModule = SysModule::where('slug', $moduleSlug)->first();

        if (!$sysModule) {
            // résoudre le problème de l'ordre de chargement entre Role et SysModule
            $sysModuleSeeder =  new SysModuleSeeder();
            $sysModuleSeeder->seedFromCsv();
            $sysModule = SysModule::where('slug', $moduleSlug)->first();
        }

        // Configuration unique pour ce contrôleur et domaine
        $controllerName = 'ApprenantKonosyController';
        $controllerBaseName = 'apprenantKonosy';
        $domainName = 'ApprenantKonosy';

        // Permissions spécifiques pour chaque type de fonctionnalité
        $featurePermissions = [
            'Édition ' => [ 'create','store','edit','update','destroy','getApprenantKonosies'],
            'Lecture' => ['index', 'show'],
            'Extraction' => ['import', 'export'],
        ];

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
        foreach ($featurePermissions as $featureName => $actions) {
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
