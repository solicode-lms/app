<?php
// Gapp v3



namespace Modules\PkgCompetences\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgCompetences\Models\CritereEvaluation;

class BaseCritereEvaluationImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?CritereEvaluation
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return CritereEvaluation::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?CritereEvaluation
    {
        $values = array_values($row);
        $reference = $values[1] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'intitule' => $values[2] ?? $existingRecord->intitule,
                'bareme' => $values[3] ?? $existingRecord->bareme,
                'phase_evaluation_id' => $values[4] ?? $existingRecord->phase_evaluation_id,
                'unite_apprentissage_id' => $values[5] ?? $existingRecord->unite_apprentissage_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new CritereEvaluation([
            'ordre' => $values[0] ?? null,
            'reference' => $reference,
            'intitule' => $values[2] ?? null,
            'bareme' => $values[3] ?? null,
            'phase_evaluation_id' => $values[4] ?? null,
            'unite_apprentissage_id' => $values[5] ?? null,
        ]);
    }
}
