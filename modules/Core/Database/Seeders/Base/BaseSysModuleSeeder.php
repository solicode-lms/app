<?php
// Gapp v3



namespace Modules\Core\Database\Seeders\Base;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\Feature;
use Modules\Core\Models\FeatureDomain;
use Modules\Core\Models\SysController;
use Modules\Core\Models\SysModule;
use Modules\Core\Services\SysModuleService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;


class BaseSysModuleSeeder extends Seeder
{
    public static int $order = 8;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/Core/Database/data/sysModules.csv");
        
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

        $sysModuleService = new SysModuleService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $sys_color_id = null;
                if (!empty($row["sys_color_reference"])) {
                    $sys_color_id = \Modules\Core\Models\SysColor::where('reference', $row["sys_color_reference"])
                        ->value('id');
                }


                $sysModuleData = [
                        'ordre' => isset($row['ordre']) && $row['ordre'] !== '' ? $row['ordre'] : null,
                        'name' => isset($row['name']) && $row['name'] !== '' ? $row['name'] : null,
                        'slug' => isset($row['slug']) && $row['slug'] !== '' ? $row['slug'] : null,
                        'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                        'is_active' => isset($row['is_active']) && $row['is_active'] !== '' ? $row['is_active'] : null,
                        'version' => isset($row['version']) && $row['version'] !== '' ? $row['version'] : null,
                        'sys_color_id' => $sys_color_id,
                    'reference' => $row['reference'] ?? null,
                ];

                $sysModule = null;
                if (!empty($row["reference"])) {
                    $sysModule = $sysModuleService->updateOrCreate(["reference" => $row["reference"]], $sysModuleData);
                } else {
                    $sysModule = $sysModuleService->create($sysModuleData);
                }
            }
        }

        fclose($csvFile);
    }


}
