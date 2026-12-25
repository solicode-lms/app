<?php
// Gapp v3



namespace Modules\PkgTableauBord\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgTableauBord\Models\SuiviAccompagnement;

class BaseSuiviAccompagnementImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?SuiviAccompagnement
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return SuiviAccompagnement::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?SuiviAccompagnement
    {
        $values = array_values($row);
        $reference = $values[8] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'realisation_tache_id' => $values[0] ?? $existingRecord->realisation_tache_id,
                'type_remediation' => $values[1] ?? $existingRecord->type_remediation,
                'formateur_id' => $values[2] ?? $existingRecord->formateur_id,
                'est_traite' => $values[3] ?? $existingRecord->est_traite,
                'diagnostic' => $values[4] ?? $existingRecord->diagnostic,
                'traite_le' => $values[5] ?? $existingRecord->traite_le,
                'constat_accompagnement' => $values[6] ?? $existingRecord->constat_accompagnement,
                'est_resolu' => $values[7] ?? $existingRecord->est_resolu,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new SuiviAccompagnement([
            'realisation_tache_id' => $values[0] ?? null,
            'type_remediation' => $values[1] ?? null,
            'formateur_id' => $values[2] ?? null,
            'est_traite' => $values[3] ?? null,
            'diagnostic' => $values[4] ?? null,
            'traite_le' => $values[5] ?? null,
            'constat_accompagnement' => $values[6] ?? null,
            'est_resolu' => $values[7] ?? null,
            'reference' => $reference,
        ]);
    }
}
