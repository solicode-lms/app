<?php
// Gapp v3



namespace Modules\PkgQcm\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgQcm\Models\AffectationQcmProjet;

class BaseAffectationQcmProjetImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?AffectationQcmProjet
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return AffectationQcmProjet::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?AffectationQcmProjet
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'qcm_id' => $values[1] ?? $existingRecord->qcm_id,
                'affectation_projet_id' => $values[2] ?? $existingRecord->affectation_projet_id,
                'date_affectation' => $values[3] ?? $existingRecord->date_affectation,
                'saise_automatique_note_qcm' => $values[4] ?? $existingRecord->saise_automatique_note_qcm,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new AffectationQcmProjet([
            'reference' => $reference,
            'qcm_id' => $values[1] ?? null,
            'affectation_projet_id' => $values[2] ?? null,
            'date_affectation' => $values[3] ?? null,
            'saise_automatique_note_qcm' => $values[4] ?? null,
        ]);
    }
}
