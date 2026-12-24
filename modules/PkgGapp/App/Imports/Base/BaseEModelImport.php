<?php
// Gapp v3



namespace Modules\PkgGapp\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgGapp\Models\EModel;

class BaseEModelImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?EModel
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return EModel::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?EModel
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'name' => $values[1] ?? $existingRecord->name,
                'table_name' => $values[2] ?? $existingRecord->table_name,
                'icon' => $values[3] ?? $existingRecord->icon,
                'is_pivot_table' => $values[4] ?? $existingRecord->is_pivot_table,
                'description' => $values[5] ?? $existingRecord->description,
                'e_package_id' => $values[6] ?? $existingRecord->e_package_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new EModel([
            'reference' => $reference,
            'name' => $values[1] ?? null,
            'table_name' => $values[2] ?? null,
            'icon' => $values[3] ?? null,
            'is_pivot_table' => $values[4] ?? null,
            'description' => $values[5] ?? null,
            'e_package_id' => $values[6] ?? null,
        ]);
    }
}
