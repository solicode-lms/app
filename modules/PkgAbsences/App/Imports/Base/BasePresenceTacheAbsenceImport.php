<?php
// Gapp v3



namespace Modules\PkgAbsences\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgAbsences\Models\PresenceTacheAbsence;

class BasePresenceTacheAbsenceImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?PresenceTacheAbsence
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return PresenceTacheAbsence::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?PresenceTacheAbsence
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'presence_id' => $values[1] ?? $existingRecord->presence_id,
                'realisation_tache_id' => $values[2] ?? $existingRecord->realisation_tache_id,
                'ancien_etat_realisation_tache_id' => $values[3] ?? $existingRecord->ancien_etat_realisation_tache_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new PresenceTacheAbsence([
            'reference' => $reference,
            'presence_id' => $values[1] ?? null,
            'realisation_tache_id' => $values[2] ?? null,
            'ancien_etat_realisation_tache_id' => $values[3] ?? null,
        ]);
    }
}
