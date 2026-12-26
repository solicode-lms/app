<?php
// Gapp v3



namespace Modules\PkgQcm\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgQcm\Models\RealisationQcm;

class BaseRealisationQcmImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?RealisationQcm
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return RealisationQcm::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?RealisationQcm
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'affectation_qcm_projet_id' => $values[1] ?? $existingRecord->affectation_qcm_projet_id,
                'qcm_id' => $values[2] ?? $existingRecord->qcm_id,
                'apprenant_id' => $values[3] ?? $existingRecord->apprenant_id,
                'etat_realisation_qcm_id' => $values[4] ?? $existingRecord->etat_realisation_qcm_id,
                'date_debut' => $values[5] ?? $existingRecord->date_debut,
                'date_fin' => $values[6] ?? $existingRecord->date_fin,
                'date_soumission' => $values[7] ?? $existingRecord->date_soumission,
                'date_validation' => $values[8] ?? $existingRecord->date_validation,
                'note_obtenu' => $values[9] ?? $existingRecord->note_obtenu,
                'statut' => $values[10] ?? $existingRecord->statut,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new RealisationQcm([
            'reference' => $reference,
            'affectation_qcm_projet_id' => $values[1] ?? null,
            'qcm_id' => $values[2] ?? null,
            'apprenant_id' => $values[3] ?? null,
            'etat_realisation_qcm_id' => $values[4] ?? null,
            'date_debut' => $values[5] ?? null,
            'date_fin' => $values[6] ?? null,
            'date_soumission' => $values[7] ?? null,
            'date_validation' => $values[8] ?? null,
            'note_obtenu' => $values[9] ?? null,
            'statut' => $values[10] ?? null,
        ]);
    }
}
