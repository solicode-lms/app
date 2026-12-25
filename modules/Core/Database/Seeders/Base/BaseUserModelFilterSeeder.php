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
use Modules\Core\Models\UserModelFilter;
use Modules\Core\Services\UserModelFilterService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;


class BaseUserModelFilterSeeder extends Seeder
{
    public static int $order = 61;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/Core/Database/data/userModelFilters.csv");
        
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

        $userModelFilterService = new UserModelFilterService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $user_id = null;
                if (!empty($row["user_reference"])) {
                    $user_id = \Modules\PkgAutorisation\Models\User::where('reference', $row["user_reference"])
                        ->value('id');
                }


                $userModelFilterData = [
                        'user_id' => $user_id,
                        'model_name' => isset($row['model_name']) && $row['model_name'] !== '' ? $row['model_name'] : null,
                        'context_key' => isset($row['context_key']) && $row['context_key'] !== '' ? $row['context_key'] : null,
                        'filters' => isset($row['filters']) && $row['filters'] !== '' ? $row['filters'] : null,
                    'reference' => $row['reference'] ?? null,
                ];

                $userModelFilter = null;
                if (!empty($row["reference"])) {
                    $userModelFilter = $userModelFilterService->updateOrCreate(["reference" => $row["reference"]], $userModelFilterData);
                } else {
                    $userModelFilter = $userModelFilterService->create($userModelFilterData);
                }
            }
        }

        fclose($csvFile);
    }


}
