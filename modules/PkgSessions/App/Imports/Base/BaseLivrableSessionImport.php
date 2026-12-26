<?php
// Gapp v3



namespace Modules\PkgSessions\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgSessions\Models\LivrableSession;

class BaseLivrableSessionImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?LivrableSession
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return LivrableSession::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?LivrableSession
    {
        $values = array_values($row);
        $reference = $values[1] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'titre' => $values[2] ?? $existingRecord->titre,
                'description' => $values[3] ?? $existingRecord->description,
                'session_formation_id' => $values[4] ?? $existingRecord->session_formation_id,
                'nature_livrable_id' => $values[5] ?? $existingRecord->nature_livrable_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new LivrableSession([
            'ordre' => $values[0] ?? null,
            'reference' => $reference,
            'titre' => $values[2] ?? null,
            'description' => $values[3] ?? null,
            'session_formation_id' => $values[4] ?? null,
            'nature_livrable_id' => $values[5] ?? null,
        ]);
    }
}
