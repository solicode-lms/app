<?php
// Gapp v3



namespace Modules\PkgWidgets\Database\Seeders\Base;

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
use Modules\PkgWidgets\Models\SnapshotIndicateurRecherche;
use Modules\PkgWidgets\Services\SnapshotIndicateurRechercheService;


class BaseSnapshotIndicateurRechercheSeeder extends Seeder
{
    public static int $order = 132;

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
        $filePath = base_path("modules/PkgWidgets/Database/data/snapshotIndicateurRecherches.csv");
        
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

        $snapshotIndicateurRechercheService = new SnapshotIndicateurRechercheService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $annee_formation_id = null;
                if (!empty($row["annee_formation_reference"])) {
                    $annee_formation_id = \Modules\PkgFormation\Models\AnneeFormation::where('reference', $row["annee_formation_reference"])
                        ->value('id');
                }
                $filiere_id = null;
                if (!empty($row["filiere_reference"])) {
                    $filiere_id = \Modules\PkgFormation\Models\Filiere::where('reference', $row["filiere_reference"])
                        ->value('id');
                }
                $groupe_id = null;
                if (!empty($row["groupe_reference"])) {
                    $groupe_id = \Modules\PkgApprenants\Models\Groupe::where('reference', $row["groupe_reference"])
                        ->value('id');
                }
                $projet_id = null;
                if (!empty($row["projet_reference"])) {
                    $projet_id = \Modules\PkgCreationProjet\Models\Projet::where('reference', $row["projet_reference"])
                        ->value('id');
                }


                $snapshotIndicateurRechercheData = [
                        'code_indicateur' => isset($row['code_indicateur']) && $row['code_indicateur'] !== '' ? $row['code_indicateur'] : null,
                        'widget_reference' => isset($row['widget_reference']) && $row['widget_reference'] !== '' ? $row['widget_reference'] : null,
                        'periode_label' => isset($row['periode_label']) && $row['periode_label'] !== '' ? $row['periode_label'] : null,
                        'date_capture' => isset($row['date_capture']) && $row['date_capture'] !== '' ? $row['date_capture'] : null,
                        'valeur_calculee' => isset($row['valeur_calculee']) && $row['valeur_calculee'] !== '' ? $row['valeur_calculee'] : null,
                        'donnees_detail_json' => isset($row['donnees_detail_json']) && $row['donnees_detail_json'] !== '' ? $row['donnees_detail_json'] : null,
                        'taille_echantillon' => isset($row['taille_echantillon']) && $row['taille_echantillon'] !== '' ? $row['taille_echantillon'] : null,
                        'regle_appliquee' => isset($row['regle_appliquee']) && $row['regle_appliquee'] !== '' ? $row['regle_appliquee'] : null,
                        'etat_donnee' => isset($row['etat_donnee']) && $row['etat_donnee'] !== '' ? $row['etat_donnee'] : null,
                        'annee_formation_id' => $annee_formation_id,
                        'filiere_id' => $filiere_id,
                        'groupe_id' => $groupe_id,
                        'projet_id' => $projet_id,
                    'reference' => $row['reference'] ?? null,
                ];

                $snapshotIndicateurRecherche = null;
                if (!empty($row["reference"])) {
                    $snapshotIndicateurRecherche = $snapshotIndicateurRechercheService->updateOrCreate(["reference" => $row["reference"]], $snapshotIndicateurRechercheData);
                } else {
                    $snapshotIndicateurRecherche = $snapshotIndicateurRechercheService->create($snapshotIndicateurRechercheData);
                }
            }
        }

        fclose($csvFile);
    }


    public function addDefaultControllerDomainFeatures(): void
    {
        // Trouver dynamiquement le module SysModule par son slug
        $moduleSlug = 'PkgWidgets'; // Slug du module
        $sysModule = SysModule::where('slug', $moduleSlug)->first();

        if (!$sysModule) {
            // résoudre le problème de l'ordre de chargement entre Role et SysModule
            $sysModuleSeeder =  new SysModuleSeeder();
            $sysModuleSeeder->seedFromCsv();
            $sysModule = SysModule::where('slug', $moduleSlug)->first();
        }

        // Configuration unique pour ce contrôleur et domaine
        $controllerName = 'SnapshotIndicateurRechercheController';
        $controllerBaseName = 'snapshotIndicateurRecherche';
        $domainName = 'SnapshotIndicateurRecherche';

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
