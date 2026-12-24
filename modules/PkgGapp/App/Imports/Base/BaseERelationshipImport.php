<?php
// Gapp v3



namespace Modules\PkgGapp\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgGapp\Models\ERelationship;

class BaseERelationshipImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?ERelationship
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return ERelationship::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?ERelationship
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'name' => $values[1] ?? $existingRecord->name,
                'type' => $values[2] ?? $existingRecord->type,
                'source_e_model_id' => $values[3] ?? $existingRecord->source_e_model_id,
                'target_e_model_id' => $values[4] ?? $existingRecord->target_e_model_id,
                'cascade_on_delete' => $values[5] ?? $existingRecord->cascade_on_delete,
                'is_cascade' => $values[6] ?? $existingRecord->is_cascade,
                'description' => $values[7] ?? $existingRecord->description,
                'column_name' => $values[8] ?? $existingRecord->column_name,
                'referenced_table' => $values[9] ?? $existingRecord->referenced_table,
                'referenced_column' => $values[10] ?? $existingRecord->referenced_column,
                'through' => $values[11] ?? $existingRecord->through,
                'with_column' => $values[12] ?? $existingRecord->with_column,
                'morph_name' => $values[13] ?? $existingRecord->morph_name,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new ERelationship([
            'reference' => $reference,
            'name' => $values[1] ?? null,
            'type' => $values[2] ?? null,
            'source_e_model_id' => $values[3] ?? null,
            'target_e_model_id' => $values[4] ?? null,
            'cascade_on_delete' => $values[5] ?? null,
            'is_cascade' => $values[6] ?? null,
            'description' => $values[7] ?? null,
            'column_name' => $values[8] ?? null,
            'referenced_table' => $values[9] ?? null,
            'referenced_column' => $values[10] ?? null,
            'through' => $values[11] ?? null,
            'with_column' => $values[12] ?? null,
            'morph_name' => $values[13] ?? null,
        ]);
    }
}
