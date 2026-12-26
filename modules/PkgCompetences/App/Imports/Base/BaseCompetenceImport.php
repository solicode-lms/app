<?php
// Gapp v3



namespace Modules\PkgCompetences\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgCompetences\Models\Competence;

class BaseCompetenceImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Competence
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Competence::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Competence
    {
        $values = array_values($row);
        $reference = $values[5] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'code' => $values[0] ?? $existingRecord->code,
                'mini_code' => $values[1] ?? $existingRecord->mini_code,
                'nom' => $values[2] ?? $existingRecord->nom,
                'module_id' => $values[3] ?? $existingRecord->module_id,
                'description' => $values[4] ?? $existingRecord->description,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Competence([
            'code' => $values[0] ?? null,
            'mini_code' => $values[1] ?? null,
            'nom' => $values[2] ?? null,
            'module_id' => $values[3] ?? null,
            'description' => $values[4] ?? null,
            'reference' => $reference,
        ]);
    }
}
