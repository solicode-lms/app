<?php
// Gapp v3



namespace Modules\PkgGapp\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgGapp\Models\EDataField;

class BaseEDataFieldImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?EDataField
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return EDataField::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?EDataField
    {
        $values = array_values($row);
        $reference = $values[7] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'name' => $values[0] ?? $existingRecord->name,
                'e_model_id' => $values[1] ?? $existingRecord->e_model_id,
                'data_type' => $values[2] ?? $existingRecord->data_type,
                'default_value' => $values[3] ?? $existingRecord->default_value,
                'column_name' => $values[4] ?? $existingRecord->column_name,
                'e_relationship_id' => $values[5] ?? $existingRecord->e_relationship_id,
                'field_order' => $values[6] ?? $existingRecord->field_order,
                'db_primaryKey' => $values[8] ?? $existingRecord->db_primaryKey,
                'db_nullable' => $values[9] ?? $existingRecord->db_nullable,
                'db_unique' => $values[10] ?? $existingRecord->db_unique,
                'calculable' => $values[11] ?? $existingRecord->calculable,
                'calculable_sql' => $values[12] ?? $existingRecord->calculable_sql,
                'description' => $values[13] ?? $existingRecord->description,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new EDataField([
            'name' => $values[0] ?? null,
            'e_model_id' => $values[1] ?? null,
            'data_type' => $values[2] ?? null,
            'default_value' => $values[3] ?? null,
            'column_name' => $values[4] ?? null,
            'e_relationship_id' => $values[5] ?? null,
            'field_order' => $values[6] ?? null,
            'reference' => $reference,
            'db_primaryKey' => $values[8] ?? null,
            'db_nullable' => $values[9] ?? null,
            'db_unique' => $values[10] ?? null,
            'calculable' => $values[11] ?? null,
            'calculable_sql' => $values[12] ?? null,
            'description' => $values[13] ?? null,
        ]);
    }
}
