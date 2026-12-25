<?php
// Gapp v3



namespace Modules\PkgRealisationTache\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgRealisationTache\Models\WorkflowTache;

class BaseWorkflowTacheImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?WorkflowTache
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return WorkflowTache::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?WorkflowTache
    {
        $values = array_values($row);
        $reference = $values[5] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'code' => $values[1] ?? $existingRecord->code,
                'titre' => $values[2] ?? $existingRecord->titre,
                'description' => $values[3] ?? $existingRecord->description,
                'is_editable_only_by_formateur' => $values[4] ?? $existingRecord->is_editable_only_by_formateur,
                'sys_color_id' => $values[6] ?? $existingRecord->sys_color_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new WorkflowTache([
            'ordre' => $values[0] ?? null,
            'code' => $values[1] ?? null,
            'titre' => $values[2] ?? null,
            'description' => $values[3] ?? null,
            'is_editable_only_by_formateur' => $values[4] ?? null,
            'reference' => $reference,
            'sys_color_id' => $values[6] ?? null,
        ]);
    }
}
