<?php
// Gapp v3



namespace Modules\PkgAbsences\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgAbsences\Models\Presence;

class BasePresenceImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Presence
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Presence::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Presence
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'seance_formation_id' => $values[1] ?? $existingRecord->seance_formation_id,
                'apprenant_id' => $values[2] ?? $existingRecord->apprenant_id,
                'confirme_apprenant_at' => $values[3] ?? $existingRecord->confirme_apprenant_at,
                'est_present' => $values[4] ?? $existingRecord->est_present,
                'remarque' => $values[5] ?? $existingRecord->remarque,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Presence([
            'reference' => $reference,
            'seance_formation_id' => $values[1] ?? null,
            'apprenant_id' => $values[2] ?? null,
            'confirme_apprenant_at' => $values[3] ?? null,
            'est_present' => $values[4] ?? null,
            'remarque' => $values[5] ?? null,
        ]);
    }
}
