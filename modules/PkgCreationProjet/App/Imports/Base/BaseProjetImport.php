<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgCreationProjet\App\Imports\Base;

use Modules\PkgCreationProjet\Models\Projet;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Facades\Log;

class BaseProjetImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     *
     * @param string $reference Référence unique de l'enregistrement.
     * @return Projet|null
     */
    private function findExistingRecord($reference): ?Projet
    {
        if($reference == null) return null;
        return Projet::where('reference', $reference)->first();
    }

    /**
     * TODO : Il faut importer ManyToOne et ManyToMany By reference
     * Crée ou met à jour un enregistrement à partir des données importées.
     *
     * @param array $row Ligne de données importée.
     * @return Projet|null
     */
    public function model(array $row)
    {
        // Convertir en tableau indexé pour gérer les colonnes par position
        $values = array_values($row);
        $reference = $values[5] ?? null; // La colonne "reference"


        // Vérifier si l'enregistrement existe
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            // Mise à jour de l'enregistrement existant
            $existingRecord->update([
                'nom' => $values[0] ?? $existingRecord->nom,
                'noteMin' => $values[1] ?? $existingRecord->noteMin,
                'noteMax' => $values[2] ?? $existingRecord->noteMax,
                'formateur_id' => $values[3] ?? $existingRecord->formateur_id,
                'description' => $values[4] ?? $existingRecord->description,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");
            return null; // Retourner null pour éviter la création d'un doublon
        }

        // Création d'un nouvel enregistrement
        return new Projet([
             'filiere_id' => $values[0] ?? null,
             'ordre' => $values[1] ?? null,
             'groupe_id' => $values[2] ?? null,
             'session_formation_id' => $values[3] ?? null,
             'titre' => $values[4] ?? null,
             'travail_a_faire' => $values[5] ?? null,
             'critere_de_travail' => $values[6] ?? null,
             'formateur_id' => $values[7] ?? null,
             'description' => $values[8] ?? null,
             'reference' => $reference,
             'is_auto_insert_chapitres' => $values[10] ?? null,
             'is_auto_calcule_note_realisation' => $values[11] ?? null,
             'is_session_formation' => $values[12] ?? null,
        ]);


    }
}