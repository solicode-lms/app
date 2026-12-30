<?php
// Gapp v3



namespace Modules\PkgSessions\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgSessions\Models\ChapitreValidation;

class BaseChapitreValidationImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?ChapitreValidation
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return ChapitreValidation::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?ChapitreValidation
    {
        $values = array_values($row);
        $reference = $values[6] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'chapitre_id' => $values[0] ?? $existingRecord->chapitre_id,
                'workflow_validation_session_id' => $values[1] ?? $existingRecord->workflow_validation_session_id,
                'user_id' => $values[2] ?? $existingRecord->user_id,
                'formateur_id' => $values[3] ?? $existingRecord->formateur_id,
                'validated_at' => $values[4] ?? $existingRecord->validated_at,
                'remarques' => $values[5] ?? $existingRecord->remarques,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new ChapitreValidation([
            'chapitre_id' => $values[0] ?? null,
            'workflow_validation_session_id' => $values[1] ?? null,
            'user_id' => $values[2] ?? null,
            'formateur_id' => $values[3] ?? null,
            'validated_at' => $values[4] ?? null,
            'remarques' => $values[5] ?? null,
            'reference' => $reference,
        ]);
    }
}
