<?php
// Gapp v3



namespace Modules\PkgAbsences\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgAbsences\Models\EmploiTemp;

class BaseEmploiTempImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?EmploiTemp
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return EmploiTemp::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?EmploiTemp
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'titre' => $values[1] ?? $existingRecord->titre,
                'date_debut' => $values[2] ?? $existingRecord->date_debut,
                'date_fin' => $values[3] ?? $existingRecord->date_fin,
                'formateur_id' => $values[4] ?? $existingRecord->formateur_id,
                'annee_formation_id' => $values[5] ?? $existingRecord->annee_formation_id,
                'remarque' => $values[6] ?? $existingRecord->remarque,
                'est_actif' => $values[7] ?? $existingRecord->est_actif,
                'gestion_automatique_absence' => $values[8] ?? $existingRecord->gestion_automatique_absence,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new EmploiTemp([
            'reference' => $reference,
            'titre' => $values[1] ?? null,
            'date_debut' => $values[2] ?? null,
            'date_fin' => $values[3] ?? null,
            'formateur_id' => $values[4] ?? null,
            'annee_formation_id' => $values[5] ?? null,
            'remarque' => $values[6] ?? null,
            'est_actif' => $values[7] ?? null,
            'gestion_automatique_absence' => $values[8] ?? null,
        ]);
    }
}
