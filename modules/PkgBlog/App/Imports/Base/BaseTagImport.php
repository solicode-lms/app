<?php
// Gapp v3



namespace Modules\PkgBlog\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgBlog\Models\Tag;

class BaseTagImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Tag
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Tag::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Tag
    {
        $values = array_values($row);
        $reference = $values[2] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'nom' => $values[0] ?? $existingRecord->nom,
                'description' => $values[1] ?? $existingRecord->description,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Tag([
            'nom' => $values[0] ?? null,
            'description' => $values[1] ?? null,
            'reference' => $reference,
        ]);
    }
}
