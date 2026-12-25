<?php
// Gapp v3



namespace Modules\Core\Database\Seeders\Base;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Database\Seeders\SysModuleSeeder;
use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\Core\Services\SysControllerService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;


class BaseSysControllerSeeder extends Seeder
{
    public static int $order = 9;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/Core/Database/data/sysControllers.csv");
        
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

        $sysControllerService = new SysControllerService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $sys_module_id = null;
                if (!empty($row["sys_module_reference"])) {
                    $sys_module_id = \Modules\Core\Models\SysModule::where('reference', $row["sys_module_reference"])
                        ->value('id');
                }


                $sysControllerData = [
                        'sys_module_id' => $sys_module_id,
                        'name' => isset($row['name']) && $row['name'] !== '' ? $row['name'] : null,
                        'slug' => isset($row['slug']) && $row['slug'] !== '' ? $row['slug'] : null,
                        'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                        'is_active' => isset($row['is_active']) && $row['is_active'] !== '' ? (bool) $row['is_active'] : false,
                    'reference' => $row['reference'] ?? null,
                ];

                $sysController = null;
                if (!empty($row["reference"])) {
                    $sysController = $sysControllerService->updateOrCreate(["reference" => $row["reference"]], $sysControllerData);
                } else {
                    $sysController = $sysControllerService->create($sysControllerData);
                }
            }
        }

        fclose($csvFile);
    }


}
