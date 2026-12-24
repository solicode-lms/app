<?php
// Gapp v3



namespace Modules\PkgGapp\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgGapp\Models\EMetadatum;

class BaseEMetadatumImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?EMetadatum
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return EMetadatum::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?EMetadatum
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'value_boolean' => $values[1] ?? $existingRecord->value_boolean,
                'value_string' => $values[2] ?? $existingRecord->value_string,
                'value_integer' => $values[3] ?? $existingRecord->value_integer,
                'value_float' => $values[4] ?? $existingRecord->value_float,
                'value_date' => $values[5] ?? $existingRecord->value_date,
                'value_datetime' => $values[6] ?? $existingRecord->value_datetime,
                'value_enum' => $values[7] ?? $existingRecord->value_enum,
                'value_json' => $values[8] ?? $existingRecord->value_json,
                'value_text' => $values[9] ?? $existingRecord->value_text,
                'e_model_id' => $values[10] ?? $existingRecord->e_model_id,
                'e_data_field_id' => $values[11] ?? $existingRecord->e_data_field_id,
                'e_metadata_definition_id' => $values[12] ?? $existingRecord->e_metadata_definition_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new EMetadatum([
            'reference' => $reference,
            'value_boolean' => $values[1] ?? null,
            'value_string' => $values[2] ?? null,
            'value_integer' => $values[3] ?? null,
            'value_float' => $values[4] ?? null,
            'value_date' => $values[5] ?? null,
            'value_datetime' => $values[6] ?? null,
            'value_enum' => $values[7] ?? null,
            'value_json' => $values[8] ?? null,
            'value_text' => $values[9] ?? null,
            'e_model_id' => $values[10] ?? null,
            'e_data_field_id' => $values[11] ?? null,
            'e_metadata_definition_id' => $values[12] ?? null,
        ]);
    }
}
