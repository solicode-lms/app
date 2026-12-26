<?php
// Gapp v3



namespace Modules\PkgAbsences\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgAbsences\Models\SeanceFormation;

class BaseSeanceFormationImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?SeanceFormation
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return SeanceFormation::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?SeanceFormation
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'seance_planning_id' => $values[1] ?? $existingRecord->seance_planning_id,
                'date_seance' => $values[2] ?? $existingRecord->date_seance,
                'remarque' => $values[3] ?? $existingRecord->remarque,
                'est_cloturee' => $values[4] ?? $existingRecord->est_cloturee,
                'forcer_confirmation_apprenant' => $values[5] ?? $existingRecord->forcer_confirmation_apprenant,
                'est_creee_automatiquement' => $values[6] ?? $existingRecord->est_creee_automatiquement,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new SeanceFormation([
            'reference' => $reference,
            'seance_planning_id' => $values[1] ?? null,
            'date_seance' => $values[2] ?? null,
            'remarque' => $values[3] ?? null,
            'est_cloturee' => $values[4] ?? null,
            'forcer_confirmation_apprenant' => $values[5] ?? null,
            'est_creee_automatiquement' => $values[6] ?? null,
        ]);
    }
}
