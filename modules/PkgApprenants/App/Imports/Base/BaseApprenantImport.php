<?php
// Gapp v3



namespace Modules\PkgApprenants\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgApprenants\Models\Apprenant;

class BaseApprenantImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Apprenant
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Apprenant::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Apprenant
    {
        $values = array_values($row);
        $reference = $values[15] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'nom' => $values[0] ?? $existingRecord->nom,
                'nom_arab' => $values[1] ?? $existingRecord->nom_arab,
                'prenom' => $values[2] ?? $existingRecord->prenom,
                'prenom_arab' => $values[3] ?? $existingRecord->prenom_arab,
                'profile_image' => $values[4] ?? $existingRecord->profile_image,
                'cin' => $values[5] ?? $existingRecord->cin,
                'date_naissance' => $values[6] ?? $existingRecord->date_naissance,
                'sexe' => $values[7] ?? $existingRecord->sexe,
                'nationalite_id' => $values[8] ?? $existingRecord->nationalite_id,
                'lieu_naissance' => $values[9] ?? $existingRecord->lieu_naissance,
                'diplome' => $values[10] ?? $existingRecord->diplome,
                'adresse' => $values[11] ?? $existingRecord->adresse,
                'niveaux_scolaire_id' => $values[12] ?? $existingRecord->niveaux_scolaire_id,
                'tele_num' => $values[13] ?? $existingRecord->tele_num,
                'user_id' => $values[14] ?? $existingRecord->user_id,
                'matricule' => $values[18] ?? $existingRecord->matricule,
                'date_inscription' => $values[20] ?? $existingRecord->date_inscription,
                'actif' => $values[21] ?? $existingRecord->actif,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Apprenant([
            'nom' => $values[0] ?? null,
            'nom_arab' => $values[1] ?? null,
            'prenom' => $values[2] ?? null,
            'prenom_arab' => $values[3] ?? null,
            'profile_image' => $values[4] ?? null,
            'cin' => $values[5] ?? null,
            'date_naissance' => $values[6] ?? null,
            'sexe' => $values[7] ?? null,
            'nationalite_id' => $values[8] ?? null,
            'lieu_naissance' => $values[9] ?? null,
            'diplome' => $values[10] ?? null,
            'adresse' => $values[11] ?? null,
            'niveaux_scolaire_id' => $values[12] ?? null,
            'tele_num' => $values[13] ?? null,
            'user_id' => $values[14] ?? null,
            'reference' => $reference,
            'matricule' => $values[18] ?? null,
            'date_inscription' => $values[20] ?? null,
            'actif' => $values[21] ?? null,
        ]);
    }
}
