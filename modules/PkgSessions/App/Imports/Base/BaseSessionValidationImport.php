<?php
// Gapp v3



namespace Modules\PkgSessions\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgSessions\Models\SessionValidation;

class BaseSessionValidationImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?SessionValidation
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return SessionValidation::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?SessionValidation
    {
        $values = array_values($row);
        $reference = $values[5] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'session_formation_id' => $values[0] ?? $existingRecord->session_formation_id,
                'workflow_validation_session_id' => $values[1] ?? $existingRecord->workflow_validation_session_id,
                'user_id' => $values[2] ?? $existingRecord->user_id,
                'validated_at' => $values[3] ?? $existingRecord->validated_at,
                'remarques' => $values[4] ?? $existingRecord->remarques,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new SessionValidation([
            'session_formation_id' => $values[0] ?? null,
            'workflow_validation_session_id' => $values[1] ?? null,
            'user_id' => $values[2] ?? null,
            'validated_at' => $values[3] ?? null,
            'remarques' => $values[4] ?? null,
            'reference' => $reference,
        ]);
    }
}
