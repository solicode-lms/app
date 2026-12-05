<?php
// Gapp v3



namespace Modules\PkgRealisationTache\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;

class BaseEtatRealisationTacheImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?EtatRealisationTache
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return EtatRealisationTache::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?EtatRealisationTache
    {
        $values = array_values($row);
        $reference = $values[5] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'nom' => $values[1] ?? $existingRecord->nom,
                'workflow_tache_id' => $values[2] ?? $existingRecord->workflow_tache_id,
                'sys_color_id' => $values[3] ?? $existingRecord->sys_color_id,
                'is_editable_only_by_formateur' => $values[4] ?? $existingRecord->is_editable_only_by_formateur,
                'formateur_id' => $values[6] ?? $existingRecord->formateur_id,
                'description' => $values[7] ?? $existingRecord->description,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new EtatRealisationTache([
            'ordre' => $values[0] ?? null,
            'nom' => $values[1] ?? null,
            'workflow_tache_id' => $values[2] ?? null,
            'sys_color_id' => $values[3] ?? null,
            'is_editable_only_by_formateur' => $values[4] ?? null,
            'reference' => $reference,
            'formateur_id' => $values[6] ?? null,
            'description' => $values[7] ?? null,
        ]);
    }
}
