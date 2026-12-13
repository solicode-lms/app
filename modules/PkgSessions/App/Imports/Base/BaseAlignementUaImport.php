<?php
// Gapp v3



namespace Modules\PkgSessions\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgSessions\Models\AlignementUa;

class BaseAlignementUaImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?AlignementUa
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return AlignementUa::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?AlignementUa
    {
        $values = array_values($row);
        $reference = $values[4] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'unite_apprentissage_id' => $values[1] ?? $existingRecord->unite_apprentissage_id,
                'session_formation_id' => $values[2] ?? $existingRecord->session_formation_id,
                'description' => $values[3] ?? $existingRecord->description,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new AlignementUa([
            'ordre' => $values[0] ?? null,
            'unite_apprentissage_id' => $values[1] ?? null,
            'session_formation_id' => $values[2] ?? null,
            'description' => $values[3] ?? null,
            'reference' => $reference,
        ]);
    }
}
