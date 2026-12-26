<?php
// Gapp v3



namespace Modules\PkgApprentissage\Database\Seeders\Base;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Database\Seeders\SysModuleSeeder;
use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\PkgApprentissage\Models\EtatRealisationModule;
use Modules\PkgApprentissage\Services\EtatRealisationModuleService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;


class BaseEtatRealisationModuleSeeder extends Seeder
{
    public static int $order = 92;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/PkgApprentissage/Database/data/etatRealisationModules.csv");
        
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

        $etatRealisationModuleService = new EtatRealisationModuleService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $sys_color_id = null;
                if (!empty($row["sys_color_reference"])) {
                    $sys_color_id = \Modules\Core\Models\SysColor::where('reference', $row["sys_color_reference"])
                        ->value('id');
                }


                $etatRealisationModuleData = [
                        'ordre' => isset($row['ordre']) && $row['ordre'] !== '' ? $row['ordre'] : null,
                        'code' => isset($row['code']) && $row['code'] !== '' ? $row['code'] : null,
                        'nom' => isset($row['nom']) && $row['nom'] !== '' ? $row['nom'] : null,
                        'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                        'sys_color_id' => $sys_color_id,
                    'reference' => $row['reference'] ?? null,
                ];

                $etatRealisationModule = null;
                if (!empty($row["reference"])) {
                    $etatRealisationModule = $etatRealisationModuleService->updateOrCreate(["reference" => $row["reference"]], $etatRealisationModuleData);
                } else {
                    $etatRealisationModule = $etatRealisationModuleService->create($etatRealisationModuleData);
                }
            }
        }

        fclose($csvFile);
    }


}
