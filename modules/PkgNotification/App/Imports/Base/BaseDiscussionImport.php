<?php
// Gapp v3



namespace Modules\PkgNotification\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgNotification\Models\Discussion;

class BaseDiscussionImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Discussion
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Discussion::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Discussion
    {
        $values = array_values($row);
        $reference = $values[9] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'titre' => $values[0] ?? $existingRecord->titre,
                'aspect' => $values[1] ?? $existingRecord->aspect,
                'statut' => $values[2] ?? $existingRecord->statut,
                'user_id' => $values[3] ?? $existingRecord->user_id,
                'discussable_type' => $values[4] ?? $existingRecord->discussable_type,
                'discussable_id' => $values[5] ?? $existingRecord->discussable_id,
                'context_type' => $values[6] ?? $existingRecord->context_type,
                'context_id' => $values[7] ?? $existingRecord->context_id,
                'reunion_demandee_at' => $values[8] ?? $existingRecord->reunion_demandee_at,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Discussion([
            'titre' => $values[0] ?? null,
            'aspect' => $values[1] ?? null,
            'statut' => $values[2] ?? null,
            'user_id' => $values[3] ?? null,
            'discussable_type' => $values[4] ?? null,
            'discussable_id' => $values[5] ?? null,
            'context_type' => $values[6] ?? null,
            'context_id' => $values[7] ?? null,
            'reunion_demandee_at' => $values[8] ?? null,
            'reference' => $reference,
        ]);
    }
}
