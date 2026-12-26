<?php
// Gapp v3



namespace Modules\PkgCreationProjet\Database\Seeders\Base;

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
use Modules\PkgCreationProjet\Models\NatureLivrable;
use Modules\PkgCreationProjet\Services\NatureLivrableService;


class BaseNatureLivrableSeeder extends Seeder
{
    public static int $order = 32;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/PkgCreationProjet/Database/data/natureLivrables.csv");
        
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

        $natureLivrableService = new NatureLivrableService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {




                $natureLivrableData = [
                        'nom' => isset($row['nom']) && $row['nom'] !== '' ? $row['nom'] : null,
                        'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                    'reference' => $row['reference'] ?? null,
                ];

                $natureLivrable = null;
                if (!empty($row["reference"])) {
                    $natureLivrable = $natureLivrableService->updateOrCreate(["reference" => $row["reference"]], $natureLivrableData);
                } else {
                    $natureLivrable = $natureLivrableService->create($natureLivrableData);
                }
            }
        }

        fclose($csvFile);
    }


}
