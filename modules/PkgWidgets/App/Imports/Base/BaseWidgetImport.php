<?php
// Gapp v3



namespace Modules\PkgWidgets\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgWidgets\Models\Widget;

class BaseWidgetImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Widget
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Widget::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Widget
    {
        $values = array_values($row);
        $reference = $values[13] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'icon' => $values[1] ?? $existingRecord->icon,
                'name' => $values[2] ?? $existingRecord->name,
                'label' => $values[3] ?? $existingRecord->label,
                'definition_metier' => $values[4] ?? $existingRecord->definition_metier,
                'type' => $values[5] ?? $existingRecord->type,
                'formule_label' => $values[6] ?? $existingRecord->formule_label,
                'section' => $values[7] ?? $existingRecord->section,
                'is_default_visible' => $values[8] ?? $existingRecord->is_default_visible,
                'color' => $values[9] ?? $existingRecord->color,
                'is_active' => $values[10] ?? $existingRecord->is_active,
                'sys_color_id' => $values[11] ?? $existingRecord->sys_color_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Widget([
            'ordre' => $values[0] ?? null,
            'icon' => $values[1] ?? null,
            'name' => $values[2] ?? null,
            'label' => $values[3] ?? null,
            'definition_metier' => $values[4] ?? null,
            'type' => $values[5] ?? null,
            'formule_label' => $values[6] ?? null,
            'section' => $values[7] ?? null,
            'is_default_visible' => $values[8] ?? null,
            'color' => $values[9] ?? null,
            'is_active' => $values[10] ?? null,
            'sys_color_id' => $values[11] ?? null,
            'reference' => $reference,
        ]);
    }
}
