<?php
// Gapp v3



namespace Modules\PkgRealisationTache\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgRealisationTache\Models\LiveCoding;

class BaseLiveCodingImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?LiveCoding
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return LiveCoding::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?LiveCoding
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'realisation_tache_id' => $values[1] ?? $existingRecord->realisation_tache_id,
                'tentative' => $values[2] ?? $existingRecord->tentative,
                'est_valide' => $values[3] ?? $existingRecord->est_valide,
                'date_passage' => $values[4] ?? $existingRecord->date_passage,
                'commentaire' => $values[5] ?? $existingRecord->commentaire,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new LiveCoding([
            'reference' => $reference,
            'realisation_tache_id' => $values[1] ?? null,
            'tentative' => $values[2] ?? null,
            'est_valide' => $values[3] ?? null,
            'date_passage' => $values[4] ?? null,
            'commentaire' => $values[5] ?? null,
        ]);
    }
}
