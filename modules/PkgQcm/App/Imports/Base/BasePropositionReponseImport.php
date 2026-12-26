<?php
// Gapp v3



namespace Modules\PkgQcm\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgQcm\Models\PropositionReponse;

class BasePropositionReponseImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?PropositionReponse
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return PropositionReponse::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?PropositionReponse
    {
        $values = array_values($row);
        $reference = $values[1] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'libelle' => $values[2] ?? $existingRecord->libelle,
                'is_correcte' => $values[3] ?? $existingRecord->is_correcte,
                'question_id' => $values[4] ?? $existingRecord->question_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new PropositionReponse([
            'ordre' => $values[0] ?? null,
            'reference' => $reference,
            'libelle' => $values[2] ?? null,
            'is_correcte' => $values[3] ?? null,
            'question_id' => $values[4] ?? null,
        ]);
    }
}
