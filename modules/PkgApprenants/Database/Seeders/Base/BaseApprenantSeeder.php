<?php
// Gapp v3



namespace Modules\PkgApprenants\Database\Seeders\Base;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Database\Seeders\SysModuleSeeder;
use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;


class BaseApprenantSeeder extends Seeder
{
    public static int $order = 23;

    // Permissions V3 spécifiques pour chaque type de fonctionnalité
    protected array $featurePermissions = [
            'Afficher' => ['show', 'getData'],
            'Lecture' => ['index', 'show', 'getData'],
            'Édition sans Ajouter' => ['index', 'show', 'edit', 'update', 'bulkUpdate', 'getData'],
            'Édition ' => ['index', 'show', 'create', 'store', 'edit', 'update', 'destroy', 'bulkUpdate', 'bulkDelete', 'getData'],
            'Extraction' => ['import', 'export'],
            'Import' => ['import'],
            'Export' => ['export'],
            'initPassword' => ['initPassword'],
            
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
        $filePath = base_path("modules/PkgApprenants/Database/data/apprenants.csv");
        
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

        $apprenantService = new ApprenantService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $nationalite_id = null;
                if (!empty($row["nationalite_reference"])) {
                    $nationalite_id = \Modules\PkgApprenants\Models\Nationalite::where('reference', $row["nationalite_reference"])
                        ->value('id');
                }
                $niveaux_scolaire_id = null;
                if (!empty($row["niveaux_scolaire_reference"])) {
                    $niveaux_scolaire_id = \Modules\PkgApprenants\Models\NiveauxScolaire::where('reference', $row["niveaux_scolaire_reference"])
                        ->value('id');
                }
                $user_id = null;
                if (!empty($row["user_reference"])) {
                    $user_id = \Modules\PkgAutorisation\Models\User::where('reference', $row["user_reference"])
                        ->value('id');
                }


                $apprenantData = [
                        'nom' => isset($row['nom']) && $row['nom'] !== '' ? $row['nom'] : null,
                        'nom_arab' => isset($row['nom_arab']) && $row['nom_arab'] !== '' ? $row['nom_arab'] : null,
                        'prenom' => isset($row['prenom']) && $row['prenom'] !== '' ? $row['prenom'] : null,
                        'prenom_arab' => isset($row['prenom_arab']) && $row['prenom_arab'] !== '' ? $row['prenom_arab'] : null,
                        'profile_image' => isset($row['profile_image']) && $row['profile_image'] !== '' ? $row['profile_image'] : null,
                        'cin' => isset($row['cin']) && $row['cin'] !== '' ? $row['cin'] : null,
                        'date_naissance' => isset($row['date_naissance']) && $row['date_naissance'] !== '' ? $row['date_naissance'] : null,
                        'sexe' => isset($row['sexe']) && $row['sexe'] !== '' ? $row['sexe'] : null,
                        'nationalite_id' => $nationalite_id,
                        'lieu_naissance' => isset($row['lieu_naissance']) && $row['lieu_naissance'] !== '' ? $row['lieu_naissance'] : null,
                        'diplome' => isset($row['diplome']) && $row['diplome'] !== '' ? $row['diplome'] : null,
                        'adresse' => isset($row['adresse']) && $row['adresse'] !== '' ? $row['adresse'] : null,
                        'niveaux_scolaire_id' => $niveaux_scolaire_id,
                        'tele_num' => isset($row['tele_num']) && $row['tele_num'] !== '' ? $row['tele_num'] : null,
                        'user_id' => $user_id,
                        'matricule' => isset($row['matricule']) && $row['matricule'] !== '' ? $row['matricule'] : null,
                        'date_inscription' => isset($row['date_inscription']) && $row['date_inscription'] !== '' ? $row['date_inscription'] : null,
                        'actif' => isset($row['actif']) && $row['actif'] !== '' ? (bool) $row['actif'] : false,
                    'reference' => $row['reference'] ?? null,
                ];

                $apprenant = null;
                if (!empty($row["reference"])) {
                    $apprenant = $apprenantService->updateOrCreate(["reference" => $row["reference"]], $apprenantData);
                } else {
                    $apprenant = $apprenantService->create($apprenantData);
                }
                if ($apprenant && !empty($row["equipeProjets"])) {
                    $equipeProjetReferences = array_filter(array_map('trim', explode('|', $row["equipeProjets"])));
                    $equipeProjetIds = \Modules\PkgCreationProjet\Models\EquipeProjet::whereIn('reference', $equipeProjetReferences)->pluck('id')->toArray();

                    if (!empty($equipeProjetIds)) {
                        $apprenant->equipeProjets()->sync($equipeProjetIds);
                        $apprenant->touch();
                    }
                }
                if ($apprenant && !empty($row["sousGroupes"])) {
                    $sousGroupeReferences = array_filter(array_map('trim', explode('|', $row["sousGroupes"])));
                    $sousGroupeIds = \Modules\PkgApprenants\Models\SousGroupe::whereIn('reference', $sousGroupeReferences)->pluck('id')->toArray();

                    if (!empty($sousGroupeIds)) {
                        $apprenant->sousGroupes()->sync($sousGroupeIds);
                        $apprenant->touch();
                    }
                }
                if ($apprenant && !empty($row["groupes"])) {
                    $groupeReferences = array_filter(array_map('trim', explode('|', $row["groupes"])));
                    $groupeIds = \Modules\PkgApprenants\Models\Groupe::whereIn('reference', $groupeReferences)->pluck('id')->toArray();

                    if (!empty($groupeIds)) {
                        $apprenant->groupes()->sync($groupeIds);
                        $apprenant->touch();
                    }
                }
            }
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
        $controllerName = 'ApprenantController';
        $controllerBaseName = 'apprenant';
        $domainName = 'Apprenant';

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
