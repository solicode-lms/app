<?php
// Gapp v3



namespace Modules\Core\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\Core\Models\SysColor;

class BaseSysColorImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?SysColor
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return SysColor::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?SysColor
    {
        $values = array_values($row);
        $reference = $values[2] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'name' => $values[0] ?? $existingRecord->name,
                'hex' => $values[1] ?? $existingRecord->hex,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new SysColor([
            'name' => $values[0] ?? null,
            'hex' => $values[1] ?? null,
            'reference' => $reference,
        ]);
    }
}
