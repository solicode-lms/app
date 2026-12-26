<?php
// Gapp v3



namespace Modules\PkgQcm\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgQcm\Models\Question;

class BaseQuestionImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Question
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Question::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Question
    {
        $values = array_values($row);
        $reference = $values[8] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'enonce' => $values[1] ?? $existingRecord->enonce,
                'explication' => $values[2] ?? $existingRecord->explication,
                'type' => $values[3] ?? $existingRecord->type,
                'is_actif' => $values[4] ?? $existingRecord->is_actif,
                'bareme' => $values[5] ?? $existingRecord->bareme,
                'qcm_id' => $values[6] ?? $existingRecord->qcm_id,
                'unite_apprentissage_id' => $values[7] ?? $existingRecord->unite_apprentissage_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Question([
            'ordre' => $values[0] ?? null,
            'enonce' => $values[1] ?? null,
            'explication' => $values[2] ?? null,
            'type' => $values[3] ?? null,
            'is_actif' => $values[4] ?? null,
            'bareme' => $values[5] ?? null,
            'qcm_id' => $values[6] ?? null,
            'unite_apprentissage_id' => $values[7] ?? null,
            'reference' => $reference,
        ]);
    }
}
