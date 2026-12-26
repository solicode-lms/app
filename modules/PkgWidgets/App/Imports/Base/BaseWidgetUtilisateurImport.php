<?php
// Gapp v3



namespace Modules\PkgWidgets\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

class BaseWidgetUtilisateurImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?WidgetUtilisateur
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return WidgetUtilisateur::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?WidgetUtilisateur
    {
        $values = array_values($row);
        $reference = $values[8] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'user_id' => $values[1] ?? $existingRecord->user_id,
                'widget_id' => $values[2] ?? $existingRecord->widget_id,
                'titre' => $values[3] ?? $existingRecord->titre,
                'sous_titre' => $values[4] ?? $existingRecord->sous_titre,
                'visible' => $values[5] ?? $existingRecord->visible,
                'is_expanded' => $values[6] ?? $existingRecord->is_expanded,
                'parametres' => $values[7] ?? $existingRecord->parametres,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new WidgetUtilisateur([
            'ordre' => $values[0] ?? null,
            'user_id' => $values[1] ?? null,
            'widget_id' => $values[2] ?? null,
            'titre' => $values[3] ?? null,
            'sous_titre' => $values[4] ?? null,
            'visible' => $values[5] ?? null,
            'is_expanded' => $values[6] ?? null,
            'parametres' => $values[7] ?? null,
        ]);
    }
}
