<?php
// Gapp v3



namespace Modules\PkgGapp\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgGapp\Models\EPackage;

class BaseEPackageImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?EPackage
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return EPackage::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?EPackage
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'name' => $values[1] ?? $existingRecord->name,
                'description' => $values[2] ?? $existingRecord->description,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new EPackage([
            'reference' => $reference,
            'name' => $values[1] ?? null,
            'description' => $values[2] ?? null,
        ]);
    }
}
