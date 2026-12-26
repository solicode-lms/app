<?php
// Gapp v3



namespace Modules\PkgApprentissage\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgApprentissage\Models\RealisationUaProjet;

class BaseRealisationUaProjetImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?RealisationUaProjet
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return RealisationUaProjet::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?RealisationUaProjet
    {
        $values = array_values($row);
        $reference = $values[7] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'realisation_tache_id' => $values[0] ?? $existingRecord->realisation_tache_id,
                'realisation_ua_id' => $values[1] ?? $existingRecord->realisation_ua_id,
                'note' => $values[2] ?? $existingRecord->note,
                'bareme' => $values[3] ?? $existingRecord->bareme,
                'remarque_formateur' => $values[4] ?? $existingRecord->remarque_formateur,
                'date_debut' => $values[5] ?? $existingRecord->date_debut,
                'date_fin' => $values[6] ?? $existingRecord->date_fin,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new RealisationUaProjet([
            'realisation_tache_id' => $values[0] ?? null,
            'realisation_ua_id' => $values[1] ?? null,
            'note' => $values[2] ?? null,
            'bareme' => $values[3] ?? null,
            'remarque_formateur' => $values[4] ?? null,
            'date_debut' => $values[5] ?? null,
            'date_fin' => $values[6] ?? null,
            'reference' => $reference,
        ]);
    }
}
