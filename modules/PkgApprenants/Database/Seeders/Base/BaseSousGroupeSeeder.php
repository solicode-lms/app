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
use Modules\PkgApprenants\Models\SousGroupe;
use Modules\PkgApprenants\Services\SousGroupeService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;


class BaseSousGroupeSeeder extends Seeder
{
    public static int $order = 70;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/PkgApprenants/Database/data/sousGroupes.csv");
        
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

        $sousGroupeService = new SousGroupeService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $groupe_id = null;
                if (!empty($row["groupe_reference"])) {
                    $groupe_id = \Modules\PkgApprenants\Models\Groupe::where('reference', $row["groupe_reference"])
                        ->value('id');
                }


                $sousGroupeData = [
                        'nom' => isset($row['nom']) && $row['nom'] !== '' ? $row['nom'] : null,
                        'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                        'groupe_id' => $groupe_id,
                    'reference' => $row['reference'] ?? null,
                ];

                $sousGroupe = null;
                if (!empty($row["reference"])) {
                    $sousGroupe = $sousGroupeService->updateOrCreate(["reference" => $row["reference"]], $sousGroupeData);
                } else {
                    $sousGroupe = $sousGroupeService->create($sousGroupeData);
                }
                if ($sousGroupe && !empty($row["apprenants"])) {
                    $apprenantReferences = array_filter(array_map('trim', explode('|', $row["apprenants"])));
                    $apprenantIds = \Modules\PkgApprenants\Models\Apprenant::whereIn('reference', $apprenantReferences)->pluck('id')->toArray();

                    if (!empty($apprenantIds)) {
                        $sousGroupe->apprenants()->sync($apprenantIds);
                        $sousGroupe->touch();
                    }
                }
            }
        }

        fclose($csvFile);
    }


}
