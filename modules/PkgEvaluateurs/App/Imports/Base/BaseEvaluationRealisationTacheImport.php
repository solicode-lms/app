<?php
// Gapp v3



namespace Modules\PkgEvaluateurs\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgEvaluateurs\Models\EvaluationRealisationTache;

class BaseEvaluationRealisationTacheImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?EvaluationRealisationTache
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return EvaluationRealisationTache::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?EvaluationRealisationTache
    {
        $values = array_values($row);
        $reference = $values[5] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'realisation_tache_id' => $values[0] ?? $existingRecord->realisation_tache_id,
                'evaluateur_id' => $values[1] ?? $existingRecord->evaluateur_id,
                'note' => $values[2] ?? $existingRecord->note,
                'message' => $values[3] ?? $existingRecord->message,
                'evaluation_realisation_projet_id' => $values[4] ?? $existingRecord->evaluation_realisation_projet_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new EvaluationRealisationTache([
            'realisation_tache_id' => $values[0] ?? null,
            'evaluateur_id' => $values[1] ?? null,
            'note' => $values[2] ?? null,
            'message' => $values[3] ?? null,
            'evaluation_realisation_projet_id' => $values[4] ?? null,
            'reference' => $reference,
        ]);
    }
}
