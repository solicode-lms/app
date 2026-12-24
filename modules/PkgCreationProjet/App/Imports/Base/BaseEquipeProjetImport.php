<?php
// Gapp v3



namespace Modules\PkgCreationProjet\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgCreationProjet\Models\EquipeProjet;

class BaseEquipeProjetImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?EquipeProjet
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return EquipeProjet::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?EquipeProjet
    {
        $values = array_values($row);
        $reference = $values[4] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'nom' => $values[0] ?? $existingRecord->nom,
                'description' => $values[2] ?? $existingRecord->description,
                'sys_color_id' => $values[3] ?? $existingRecord->sys_color_id,
                'projet_id' => $values[5] ?? $existingRecord->projet_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new EquipeProjet([
            'nom' => $values[0] ?? null,
            'description' => $values[2] ?? null,
            'sys_color_id' => $values[3] ?? null,
            'reference' => $reference,
            'projet_id' => $values[5] ?? null,
        ]);
    }
}
