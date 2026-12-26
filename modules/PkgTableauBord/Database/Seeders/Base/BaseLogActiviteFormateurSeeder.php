<?php
// Gapp v3



namespace Modules\PkgTableauBord\Database\Seeders\Base;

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
use Modules\PkgTableauBord\Models\LogActiviteFormateur;
use Modules\PkgTableauBord\Services\LogActiviteFormateurService;


class BaseLogActiviteFormateurSeeder extends Seeder
{
    public static int $order = 114;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/PkgTableauBord/Database/data/logActiviteFormateurs.csv");
        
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

        $logActiviteFormateurService = new LogActiviteFormateurService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $formateur_id = null;
                if (!empty($row["formateur_reference"])) {
                    $formateur_id = \Modules\PkgFormation\Models\Formateur::where('reference', $row["formateur_reference"])
                        ->value('id');
                }


                $logActiviteFormateurData = [
                        'formateur_id' => $formateur_id,
                        'type_activite' => isset($row['type_activite']) && $row['type_activite'] !== '' ? $row['type_activite'] : null,
                        'duree_secondes' => isset($row['duree_secondes']) && $row['duree_secondes'] !== '' ? $row['duree_secondes'] : null,
                        'date_activite' => isset($row['date_activite']) && $row['date_activite'] !== '' ? $row['date_activite'] : null,
                        'semaine_annee' => isset($row['semaine_annee']) && $row['semaine_annee'] !== '' ? $row['semaine_annee'] : null,
                    'reference' => $row['reference'] ?? null,
                ];

                $logActiviteFormateur = null;
                if (!empty($row["reference"])) {
                    $logActiviteFormateur = $logActiviteFormateurService->updateOrCreate(["reference" => $row["reference"]], $logActiviteFormateurData);
                } else {
                    $logActiviteFormateur = $logActiviteFormateurService->create($logActiviteFormateurData);
                }
            }
        }

        fclose($csvFile);
    }


}
