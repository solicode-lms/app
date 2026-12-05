<?php
// Gapp v3



namespace Modules\PkgCreationProjet\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgCreationProjet\Models\Resource;

class BaseResourceImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Resource
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Resource::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Resource
    {
        $values = array_values($row);
        $reference = $values[4] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'nom' => $values[0] ?? $existingRecord->nom,
                'lien' => $values[1] ?? $existingRecord->lien,
                'description' => $values[2] ?? $existingRecord->description,
                'projet_id' => $values[3] ?? $existingRecord->projet_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Resource([
            'nom' => $values[0] ?? null,
            'lien' => $values[1] ?? null,
            'description' => $values[2] ?? null,
            'projet_id' => $values[3] ?? null,
            'reference' => $reference,
        ]);
    }
}
