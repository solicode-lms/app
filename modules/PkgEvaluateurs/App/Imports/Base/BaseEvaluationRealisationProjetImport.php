<?php
// Gapp v3



namespace Modules\PkgEvaluateurs\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgEvaluateurs\Models\EvaluationRealisationProjet;

class BaseEvaluationRealisationProjetImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?EvaluationRealisationProjet
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return EvaluationRealisationProjet::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?EvaluationRealisationProjet
    {
        $values = array_values($row);
        $reference = $values[5] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'realisation_projet_id' => $values[0] ?? $existingRecord->realisation_projet_id,
                'evaluateur_id' => $values[1] ?? $existingRecord->evaluateur_id,
                'date_evaluation' => $values[2] ?? $existingRecord->date_evaluation,
                'etat_evaluation_projet_id' => $values[3] ?? $existingRecord->etat_evaluation_projet_id,
                'remarques' => $values[4] ?? $existingRecord->remarques,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new EvaluationRealisationProjet([
            'realisation_projet_id' => $values[0] ?? null,
            'evaluateur_id' => $values[1] ?? null,
            'date_evaluation' => $values[2] ?? null,
            'etat_evaluation_projet_id' => $values[3] ?? null,
            'remarques' => $values[4] ?? null,
            'reference' => $reference,
        ]);
    }
}
