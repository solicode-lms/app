<?php
// Gapp v3

namespace Modules\PkgWidgets\App\Imports\Base;

use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

/**
 * Import Excel/CSV généré par Gapp pour l'entité WidgetUtilisateur.
 *
 * @gapp-version V3
 */
class BaseWidgetUtilisateurImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        return new WidgetUtilisateur([
            'ordre' => $row['ordre'] ?? 0,
            'user_id' => $row['user_id'] ?? null,
            'widget_id' => $row['widget_id'] ?? null,
            'titre' => $row['titre'] ?? null,
            'sous_titre' => $row['sous_titre'] ?? null,
            'visible' => isset($row['visible']) ? (bool) $row['visible'] : true,
        ]);
    }
}
