<?php
// Gapp v3



namespace Modules\PkgCompetences\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgCompetences\Models\MicroCompetence;

class BaseMicroCompetenceImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?MicroCompetence
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return MicroCompetence::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?MicroCompetence
    {
        $values = array_values($row);
        $reference = $values[7] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'code' => $values[1] ?? $existingRecord->code,
                'titre' => $values[2] ?? $existingRecord->titre,
                'sous_titre' => $values[3] ?? $existingRecord->sous_titre,
                'competence_id' => $values[4] ?? $existingRecord->competence_id,
                'lien' => $values[5] ?? $existingRecord->lien,
                'description' => $values[6] ?? $existingRecord->description,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new MicroCompetence([
            'ordre' => $values[0] ?? null,
            'code' => $values[1] ?? null,
            'titre' => $values[2] ?? null,
            'sous_titre' => $values[3] ?? null,
            'competence_id' => $values[4] ?? null,
            'lien' => $values[5] ?? null,
            'description' => $values[6] ?? null,
            'reference' => $reference,
        ]);
    }
}
