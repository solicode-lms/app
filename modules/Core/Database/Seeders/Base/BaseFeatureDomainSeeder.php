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
use Modules\Core\Services\FeatureDomainService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;


class BaseFeatureDomainSeeder extends Seeder
{
    public static int $order = 10;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/Core/Database/data/featureDomains.csv");
        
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

        $featureDomainService = new FeatureDomainService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $sys_module_id = null;
                if (!empty($row["sys_module_reference"])) {
                    $sys_module_id = \Modules\Core\Models\SysModule::where('reference', $row["sys_module_reference"])
                        ->value('id');
                }


                $featureDomainData = [
                        'name' => isset($row['name']) && $row['name'] !== '' ? $row['name'] : null,
                        'slug' => isset($row['slug']) && $row['slug'] !== '' ? $row['slug'] : null,
                        'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                        'sys_module_id' => $sys_module_id,
                    'reference' => $row['reference'] ?? null,
                ];

                $featureDomain = null;
                if (!empty($row["reference"])) {
                    $featureDomain = $featureDomainService->updateOrCreate(["reference" => $row["reference"]], $featureDomainData);
                } else {
                    $featureDomain = $featureDomainService->create($featureDomainData);
                }
            }
        }

        fclose($csvFile);
    }


}
