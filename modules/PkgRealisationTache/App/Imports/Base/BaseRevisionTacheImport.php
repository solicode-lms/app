<?php
// Gapp v3



namespace Modules\PkgRealisationTache\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgRealisationTache\Models\RevisionTache;

class BaseRevisionTacheImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?RevisionTache
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return RevisionTache::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?RevisionTache
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'realisation_tache_id' => $values[1] ?? $existingRecord->realisation_tache_id,
                'tentative' => $values[2] ?? $existingRecord->tentative,
                'date_demande' => $values[3] ?? $existingRecord->date_demande,
                'message_formateur' => $values[4] ?? $existingRecord->message_formateur,
                'date_soumission' => $values[5] ?? $existingRecord->date_soumission,
                'date_validation' => $values[6] ?? $existingRecord->date_validation,
                'est_valide' => $values[7] ?? $existingRecord->est_valide,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new RevisionTache([
            'reference' => $reference,
            'realisation_tache_id' => $values[1] ?? null,
            'tentative' => $values[2] ?? null,
            'date_demande' => $values[3] ?? null,
            'message_formateur' => $values[4] ?? null,
            'date_soumission' => $values[5] ?? null,
            'date_validation' => $values[6] ?? null,
            'est_valide' => $values[7] ?? null,
        ]);
    }
}
