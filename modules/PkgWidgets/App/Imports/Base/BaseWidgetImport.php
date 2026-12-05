<?php
// Gapp v3

namespace Modules\PkgWidgets\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgWidgets\Models\Widget;

/**
 * Import Excel/CSV généré par Gapp pour l'entité Widget.
 *
 * @gapp-version V3
 */
class BaseWidgetImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $reference = $row['reference'] ?? null;
        $attributes = [
            'ordre' => $row['ordre'] ?? 0,
            'icon' => $row['icon'] ?? null,
            'name' => $row['name'] ?? null,
            'label' => $row['label'] ?? null,
            'type' => $row['type'] ?? 'card',
            'section' => $row['section'] ?? null,
            'is_default_visible' => isset($row['is_default_visible']) ? (bool) $row['is_default_visible'] : true,
        ];

        if ($reference) {
            $existing = Widget::where('reference', $reference)->first();
            if ($existing) {
                $existing->update($attributes);
                Log::info("Widget mis à jour : {$reference}");
                return null;
            }
            $attributes['reference'] = $reference;
        }

        return new Widget($attributes);
    }
}
