<?php
// Gapp v3



namespace Modules\PkgRealisationProjets\Database\Seeders\Base;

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
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Services\EtatsRealisationProjetService;


class BaseEtatsRealisationProjetSeeder extends Seeder
{
    public static int $order = 42;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/PkgRealisationProjets/Database/data/etatsRealisationProjets.csv");
        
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

        $etatsRealisationProjetService = new EtatsRealisationProjetService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $sys_color_id = null;
                if (!empty($row["sys_color_reference"])) {
                    $sys_color_id = \Modules\Core\Models\SysColor::where('reference', $row["sys_color_reference"])
                        ->value('id');
                }


                $etatsRealisationProjetData = [
                        'ordre' => isset($row['ordre']) && $row['ordre'] !== '' ? $row['ordre'] : null,
                        'titre' => isset($row['titre']) && $row['titre'] !== '' ? $row['titre'] : null,
                        'code' => isset($row['code']) && $row['code'] !== '' ? $row['code'] : null,
                        'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                        'sys_color_id' => $sys_color_id,
                        'is_editable_by_formateur' => isset($row['is_editable_by_formateur']) && $row['is_editable_by_formateur'] !== '' ? (bool) $row['is_editable_by_formateur'] : false,
                    'reference' => $row['reference'] ?? null,
                ];

                $etatsRealisationProjet = null;
                if (!empty($row["reference"])) {
                    $etatsRealisationProjet = $etatsRealisationProjetService->updateOrCreate(["reference" => $row["reference"]], $etatsRealisationProjetData);
                } else {
                    $etatsRealisationProjet = $etatsRealisationProjetService->create($etatsRealisationProjetData);
                }
            }
        }

        fclose($csvFile);
    }


}
