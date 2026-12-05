<?php
// Gapp v3



namespace Modules\PkgFormation\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgFormation\Models\Formateur;

class BaseFormateurImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Formateur
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Formateur::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Formateur
    {
        $values = array_values($row);
        $reference = $values[15] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'matricule' => $values[0] ?? $existingRecord->matricule,
                'nom' => $values[1] ?? $existingRecord->nom,
                'prenom' => $values[2] ?? $existingRecord->prenom,
                'prenom_arab' => $values[3] ?? $existingRecord->prenom_arab,
                'nom_arab' => $values[5] ?? $existingRecord->nom_arab,
                'email' => $values[7] ?? $existingRecord->email,
                'tele_num' => $values[8] ?? $existingRecord->tele_num,
                'adresse' => $values[9] ?? $existingRecord->adresse,
                'diplome' => $values[10] ?? $existingRecord->diplome,
                'echelle' => $values[11] ?? $existingRecord->echelle,
                'echelon' => $values[12] ?? $existingRecord->echelon,
                'profile_image' => $values[13] ?? $existingRecord->profile_image,
                'user_id' => $values[14] ?? $existingRecord->user_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Formateur([
            'matricule' => $values[0] ?? null,
            'nom' => $values[1] ?? null,
            'prenom' => $values[2] ?? null,
            'prenom_arab' => $values[3] ?? null,
            'nom_arab' => $values[5] ?? null,
            'email' => $values[7] ?? null,
            'tele_num' => $values[8] ?? null,
            'adresse' => $values[9] ?? null,
            'diplome' => $values[10] ?? null,
            'echelle' => $values[11] ?? null,
            'echelon' => $values[12] ?? null,
            'profile_image' => $values[13] ?? null,
            'user_id' => $values[14] ?? null,
            'reference' => $reference,
        ]);
    }
}
