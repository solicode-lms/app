<?php
// Gapp v3



namespace Modules\Core\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\Core\Models\MenuItem;

class BaseMenuItemImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?MenuItem
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return MenuItem::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?MenuItem
    {
        $values = array_values($row);
        $reference = $values[12] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'role_id' => $values[1] ?? $existingRecord->role_id,
                'label' => $values[2] ?? $existingRecord->label,
                'parent_id' => $values[3] ?? $existingRecord->parent_id,
                'icon' => $values[4] ?? $existingRecord->icon,
                'route_name' => $values[5] ?? $existingRecord->route_name,
                'permission_name' => $values[6] ?? $existingRecord->permission_name,
                'is_active' => $values[7] ?? $existingRecord->is_active,
                'sys_module_id' => $values[8] ?? $existingRecord->sys_module_id,
                'url_pattern' => $values[9] ?? $existingRecord->url_pattern,
                'route_params' => $values[10] ?? $existingRecord->route_params,
                'is_custom' => $values[11] ?? $existingRecord->is_custom,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new MenuItem([
            'ordre' => $values[0] ?? null,
            'role_id' => $values[1] ?? null,
            'label' => $values[2] ?? null,
            'parent_id' => $values[3] ?? null,
            'icon' => $values[4] ?? null,
            'route_name' => $values[5] ?? null,
            'permission_name' => $values[6] ?? null,
            'is_active' => $values[7] ?? null,
            'sys_module_id' => $values[8] ?? null,
            'url_pattern' => $values[9] ?? null,
            'route_params' => $values[10] ?? null,
            'is_custom' => $values[11] ?? null,
            'reference' => $reference,
        ]);
    }
}
