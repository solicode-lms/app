<?php
// Gapp v3



namespace Modules\PkgFormation\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgFormation\Models\Module;

class BaseModuleImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Module
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Module::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Module
    {
        $values = array_values($row);
        $reference = $values[6] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'code' => $values[0] ?? $existingRecord->code,
                'nom' => $values[1] ?? $existingRecord->nom,
                'description' => $values[2] ?? $existingRecord->description,
                'masse_horaire' => $values[3] ?? $existingRecord->masse_horaire,
                'filiere_id' => $values[4] ?? $existingRecord->filiere_id,
                'isHaveUa' => $values[5] ?? $existingRecord->isHaveUa,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Module([
            'code' => $values[0] ?? null,
            'nom' => $values[1] ?? null,
            'description' => $values[2] ?? null,
            'masse_horaire' => $values[3] ?? null,
            'filiere_id' => $values[4] ?? null,
            'isHaveUa' => $values[5] ?? null,
            'reference' => $reference,
        ]);
    }
}
