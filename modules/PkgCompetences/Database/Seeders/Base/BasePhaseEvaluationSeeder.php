<?php
// Gapp v3



namespace Modules\PkgCompetences\Database\Seeders\Base;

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
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCompetences\Services\PhaseEvaluationService;


class BasePhaseEvaluationSeeder extends Seeder
{
    public static int $order = 77;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/PkgCompetences/Database/data/phaseEvaluations.csv");
        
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

        $phaseEvaluationService = new PhaseEvaluationService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {




                $phaseEvaluationData = [
                        'ordre' => isset($row['ordre']) && $row['ordre'] !== '' ? $row['ordre'] : null,
                        'code' => isset($row['code']) && $row['code'] !== '' ? $row['code'] : null,
                        'libelle' => isset($row['libelle']) && $row['libelle'] !== '' ? $row['libelle'] : null,
                        'coefficient' => isset($row['coefficient']) && $row['coefficient'] !== '' ? $row['coefficient'] : null,
                        'description' => isset($row['description']) && $row['description'] !== '' ? $row['description'] : null,
                    'reference' => $row['reference'] ?? null,
                ];

                $phaseEvaluation = null;
                if (!empty($row["reference"])) {
                    $phaseEvaluation = $phaseEvaluationService->updateOrCreate(["reference" => $row["reference"]], $phaseEvaluationData);
                } else {
                    $phaseEvaluation = $phaseEvaluationService->create($phaseEvaluationData);
                }
            }
        }

        fclose($csvFile);
    }


}
