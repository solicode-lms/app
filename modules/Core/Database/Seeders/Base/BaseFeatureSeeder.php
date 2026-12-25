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
use Modules\Core\Services\FeatureService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;


class BaseFeatureSeeder extends Seeder
{
    public static int $order = 11;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/Core/Database/data/features.csv");
        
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

        $featureService = new FeatureService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $feature_domain_id = null;
                if (!empty($row["feature_domain_reference"])) {
                    $feature_domain_id = \Modules\Core\Models\FeatureDomain::where('reference', $row["feature_domain_reference"])
                        ->value('id');
                }


                $featureData = [
                        'name' => isset($row['name']) && $row['name'] !== '' ? $row['name'] : null,
                        'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                        'feature_domain_id' => $feature_domain_id,
                    'reference' => $row['reference'] ?? null,
                ];

                $feature = null;
                if (!empty($row["reference"])) {
                    $feature = $featureService->updateOrCreate(["reference" => $row["reference"]], $featureData);
                } else {
                    $feature = $featureService->create($featureData);
                }
                if ($feature && !empty($row["permissions"])) {
                    $permissionReferences = array_filter(array_map('trim', explode('|', $row["permissions"])));
                    $permissionIds = \Modules\PkgAutorisation\Models\Permission::whereIn('reference', $permissionReferences)->pluck('id')->toArray();

                    if (!empty($permissionIds)) {
                        $feature->permissions()->sync($permissionIds);
                        $feature->touch();
                    }
                }
            }
        }

        fclose($csvFile);
    }


}
