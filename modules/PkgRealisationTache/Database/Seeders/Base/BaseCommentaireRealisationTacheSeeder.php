<?php
// Gapp v3



namespace Modules\PkgRealisationTache\Database\Seeders\Base;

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
use Modules\PkgRealisationTache\Models\CommentaireRealisationTache;
use Modules\PkgRealisationTache\Services\CommentaireRealisationTacheService;


class BaseCommentaireRealisationTacheSeeder extends Seeder
{
    public static int $order = 53;

    public function run(): void
    {

        // Ajouter les données à partir d'un fichier CSV
        $this->seedFromCsv();

    }

    public function seedFromCsv(): void
    {
        $filePath = base_path("modules/PkgRealisationTache/Database/data/commentaireRealisationTaches.csv");
        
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

        $commentaireRealisationTacheService = new CommentaireRealisationTacheService();

        // Lire les données restantes en associant chaque valeur à son nom de colonne
        while (($data = fgetcsv($csvFile)) !== false) {
            $row = array_combine($headers, $data);
            if ($row) {


                $realisation_tache_id = null;
                if (!empty($row["realisation_tache_reference"])) {
                    $realisation_tache_id = \Modules\PkgRealisationTache\Models\RealisationTache::where('reference', $row["realisation_tache_reference"])
                        ->value('id');
                }
                $formateur_id = null;
                if (!empty($row["formateur_reference"])) {
                    $formateur_id = \Modules\PkgFormation\Models\Formateur::where('reference', $row["formateur_reference"])
                        ->value('id');
                }
                $apprenant_id = null;
                if (!empty($row["apprenant_reference"])) {
                    $apprenant_id = \Modules\PkgApprenants\Models\Apprenant::where('reference', $row["apprenant_reference"])
                        ->value('id');
                }


                $commentaireRealisationTacheData = [
                        'commentaire' => isset($row['commentaire']) && $row['commentaire'] !== '' ? $row['commentaire'] : null,
                        'dateCommentaire' => isset($row['dateCommentaire']) && $row['dateCommentaire'] !== '' ? $row['dateCommentaire'] : null,
                        'realisation_tache_id' => $realisation_tache_id,
                        'formateur_id' => $formateur_id,
                        'apprenant_id' => $apprenant_id,
                    'reference' => $row['reference'] ?? null,
                ];

                $commentaireRealisationTache = null;
                if (!empty($row["reference"])) {
                    $commentaireRealisationTache = $commentaireRealisationTacheService->updateOrCreate(["reference" => $row["reference"]], $commentaireRealisationTacheData);
                } else {
                    $commentaireRealisationTache = $commentaireRealisationTacheService->create($commentaireRealisationTacheData);
                }
            }
        }

        fclose($csvFile);
    }


}
