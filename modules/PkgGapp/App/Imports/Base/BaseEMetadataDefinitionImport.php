<?php
// Gapp v3



namespace Modules\PkgGapp\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgGapp\Models\EMetadataDefinition;

class BaseEMetadataDefinitionImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?EMetadataDefinition
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return EMetadataDefinition::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?EMetadataDefinition
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'name' => $values[1] ?? $existingRecord->name,
                'groupe' => $values[2] ?? $existingRecord->groupe,
                'type' => $values[3] ?? $existingRecord->type,
                'scope' => $values[4] ?? $existingRecord->scope,
                'description' => $values[5] ?? $existingRecord->description,
                'default_value' => $values[6] ?? $existingRecord->default_value,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new EMetadataDefinition([
            'reference' => $reference,
            'name' => $values[1] ?? null,
            'groupe' => $values[2] ?? null,
            'type' => $values[3] ?? null,
            'scope' => $values[4] ?? null,
            'description' => $values[5] ?? null,
            'default_value' => $values[6] ?? null,
        ]);
    }
}
