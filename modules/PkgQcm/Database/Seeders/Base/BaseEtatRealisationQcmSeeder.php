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
use Modules\PkgQcm\Models\EtatRealisationQcm;
use Modules\PkgQcm\Services\EtatRealisationQcmService;


class BaseEtatRealisationQcmSeeder extends Seeder
{
    public static int $order = 98;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/PkgQcm/Database/data/etatRealisationQcms.csv");
        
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

        $etatRealisationQcmService = new EtatRealisationQcmService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $sys_color_id = null;
                if (!empty($row["sys_color_reference"])) {
                    $sys_color_id = \Modules\Core\Models\SysColor::where('reference', $row["sys_color_reference"])
                        ->value('id');
                }


                $etatRealisationQcmData = [
                        'titre' => isset($row['titre']) && $row['titre'] !== '' ? $row['titre'] : null,
                        'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                        'is_editable_by_formateur' => isset($row['is_editable_by_formateur']) && $row['is_editable_by_formateur'] !== '' ? (bool) $row['is_editable_by_formateur'] : false,
                        'sys_color_id' => $sys_color_id,
                    'reference' => $row['reference'] ?? null,
                ];

                $etatRealisationQcm = null;
                if (!empty($row["reference"])) {
                    $etatRealisationQcm = $etatRealisationQcmService->updateOrCreate(["reference" => $row["reference"]], $etatRealisationQcmData);
                } else {
                    $etatRealisationQcm = $etatRealisationQcmService->create($etatRealisationQcmData);
                }
            }
        }

        fclose($csvFile);
    }


}
