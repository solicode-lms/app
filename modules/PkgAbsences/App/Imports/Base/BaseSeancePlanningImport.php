<?php
// Gapp v3



namespace Modules\PkgAbsences\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgAbsences\Models\SeancePlanning;

class BaseSeancePlanningImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?SeancePlanning
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return SeancePlanning::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?SeancePlanning
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'emploi_temps_id' => $values[1] ?? $existingRecord->emploi_temps_id,
                'groupe_id' => $values[2] ?? $existingRecord->groupe_id,
                'jour_semaine' => $values[3] ?? $existingRecord->jour_semaine,
                'code_seance' => $values[4] ?? $existingRecord->code_seance,
                'est_confirmee' => $values[5] ?? $existingRecord->est_confirmee,
                'remarque' => $values[6] ?? $existingRecord->remarque,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new SeancePlanning([
            'reference' => $reference,
            'emploi_temps_id' => $values[1] ?? null,
            'groupe_id' => $values[2] ?? null,
            'jour_semaine' => $values[3] ?? null,
            'code_seance' => $values[4] ?? null,
            'est_confirmee' => $values[5] ?? null,
            'remarque' => $values[6] ?? null,
        ]);
    }
}
