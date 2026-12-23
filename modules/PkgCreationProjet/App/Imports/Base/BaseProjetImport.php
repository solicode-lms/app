<?php
// Gapp v3



namespace Modules\PkgCreationProjet\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgCreationProjet\Models\Projet;

class BaseProjetImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Projet
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Projet::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Projet
    {
        $values = array_values($row);
        $reference = $values[9] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'filiere_id' => $values[0] ?? $existingRecord->filiere_id,
                'ordre' => $values[1] ?? $existingRecord->ordre,
                'groupe_id' => $values[2] ?? $existingRecord->groupe_id,
                'session_formation_id' => $values[3] ?? $existingRecord->session_formation_id,
                'titre' => $values[4] ?? $existingRecord->titre,
                'travail_a_faire' => $values[5] ?? $existingRecord->travail_a_faire,
                'critere_de_travail' => $values[6] ?? $existingRecord->critere_de_travail,
                'formateur_id' => $values[7] ?? $existingRecord->formateur_id,
                'description' => $values[8] ?? $existingRecord->description,
                'is_auto_insert_chapitres' => $values[10] ?? $existingRecord->is_auto_insert_chapitres,
                'is_auto_calcule_note_realisation' => $values[11] ?? $existingRecord->is_auto_calcule_note_realisation,
                'is_session_formation' => $values[12] ?? $existingRecord->is_session_formation,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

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
