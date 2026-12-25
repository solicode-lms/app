<?php
// Gapp v3



namespace Modules\PkgAutorisation\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgAutorisation\Models\Permission;

class BasePermissionImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Permission
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Permission::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Permission
    {
        $values = array_values($row);
        $reference = $values[3] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'name' => $values[0] ?? $existingRecord->name,
                'guard_name' => $values[1] ?? $existingRecord->guard_name,
                'controller_id' => $values[2] ?? $existingRecord->controller_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Permission([
            'name' => $values[0] ?? null,
            'guard_name' => $values[1] ?? null,
            'controller_id' => $values[2] ?? null,
            'reference' => $reference,
        ]);
    }
}
