<?php
// Gapp v3



namespace Modules\PkgApprentissage\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgApprentissage\Models\RealisationUaPrototype;

class BaseRealisationUaPrototypeImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?RealisationUaPrototype
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return RealisationUaPrototype::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?RealisationUaPrototype
    {
        $values = array_values($row);
        $reference = $values[7] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'realisation_tache_id' => $values[0] ?? $existingRecord->realisation_tache_id,
                'realisation_ua_id' => $values[1] ?? $existingRecord->realisation_ua_id,
                'bareme' => $values[2] ?? $existingRecord->bareme,
                'note' => $values[3] ?? $existingRecord->note,
                'remarque_formateur' => $values[4] ?? $existingRecord->remarque_formateur,
                'date_debut' => $values[5] ?? $existingRecord->date_debut,
                'date_fin' => $values[6] ?? $existingRecord->date_fin,
                'note_qcm' => $values[8] ?? $existingRecord->note_qcm,
                'barem_qcm' => $values[10] ?? $existingRecord->barem_qcm,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new RealisationUaPrototype([
            'realisation_tache_id' => $values[0] ?? null,
            'realisation_ua_id' => $values[1] ?? null,
            'bareme' => $values[2] ?? null,
            'note' => $values[3] ?? null,
            'remarque_formateur' => $values[4] ?? null,
            'date_debut' => $values[5] ?? null,
            'date_fin' => $values[6] ?? null,
            'reference' => $reference,
            'note_qcm' => $values[8] ?? null,
            'barem_qcm' => $values[10] ?? null,
        ]);
    }
}
