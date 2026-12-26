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
use Modules\PkgApprenants\Models\ApprenantKonosy;
use Modules\PkgApprenants\Services\ApprenantKonosyService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;


class BaseApprenantKonosySeeder extends Seeder
{
    public static int $order = 15;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/PkgApprenants/Database/data/apprenantKonosies.csv");
        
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

        $apprenantKonosyService = new ApprenantKonosyService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {




                $apprenantKonosyData = [
                        'MatriculeEtudiant' => isset($row['MatriculeEtudiant']) && $row['MatriculeEtudiant'] !== '' ? $row['MatriculeEtudiant'] : null,
                        'Nom' => isset($row['Nom']) && $row['Nom'] !== '' ? $row['Nom'] : null,
                        'Prenom' => isset($row['Prenom']) && $row['Prenom'] !== '' ? $row['Prenom'] : null,
                        'Sexe' => isset($row['Sexe']) && $row['Sexe'] !== '' ? $row['Sexe'] : null,
                        'EtudiantActif' => isset($row['EtudiantActif']) && $row['EtudiantActif'] !== '' ? $row['EtudiantActif'] : null,
                        'Diplome' => isset($row['Diplome']) && $row['Diplome'] !== '' ? $row['Diplome'] : null,
                        'Principale' => isset($row['Principale']) && $row['Principale'] !== '' ? $row['Principale'] : null,
                        'LibelleLong' => isset($row['LibelleLong']) && $row['LibelleLong'] !== '' ? $row['LibelleLong'] : null,
                        'CodeDiplome' => isset($row['CodeDiplome']) && $row['CodeDiplome'] !== '' ? $row['CodeDiplome'] : null,
                        'DateNaissance' => isset($row['DateNaissance']) && $row['DateNaissance'] !== '' ? $row['DateNaissance'] : null,
                        'DateInscription' => isset($row['DateInscription']) && $row['DateInscription'] !== '' ? $row['DateInscription'] : null,
                        'LieuNaissance' => isset($row['LieuNaissance']) && $row['LieuNaissance'] !== '' ? $row['LieuNaissance'] : null,
                        'CIN' => isset($row['CIN']) && $row['CIN'] !== '' ? $row['CIN'] : null,
                        'NTelephone' => isset($row['NTelephone']) && $row['NTelephone'] !== '' ? $row['NTelephone'] : null,
                        'Adresse' => isset($row['Adresse']) && $row['Adresse'] !== '' ? $row['Adresse'] : null,
                        'Nationalite' => isset($row['Nationalite']) && $row['Nationalite'] !== '' ? $row['Nationalite'] : null,
                        'Nom_Arabe' => isset($row['Nom_Arabe']) && $row['Nom_Arabe'] !== '' ? $row['Nom_Arabe'] : null,
                        'Prenom_Arabe' => isset($row['Prenom_Arabe']) && $row['Prenom_Arabe'] !== '' ? $row['Prenom_Arabe'] : null,
                        'NiveauScolaire' => isset($row['NiveauScolaire']) && $row['NiveauScolaire'] !== '' ? $row['NiveauScolaire'] : null,
                    'reference' => $row['reference'] ?? null,
                ];

                $apprenantKonosy = null;
                if (!empty($row["reference"])) {
                    $apprenantKonosy = $apprenantKonosyService->updateOrCreate(["reference" => $row["reference"]], $apprenantKonosyData);
                } else {
                    $apprenantKonosy = $apprenantKonosyService->create($apprenantKonosyData);
                }
            }
        }

        fclose($csvFile);
    }


}
