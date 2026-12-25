<?php
// Gapp v3



namespace Modules\PkgRealisationTache\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;

class BaseHistoriqueRealisationTacheImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?HistoriqueRealisationTache
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return HistoriqueRealisationTache::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?HistoriqueRealisationTache
    {
        $values = array_values($row);
        $reference = $values[4] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'changement' => $values[0] ?? $existingRecord->changement,
                'dateModification' => $values[1] ?? $existingRecord->dateModification,
                'realisation_tache_id' => $values[2] ?? $existingRecord->realisation_tache_id,
                'user_id' => $values[3] ?? $existingRecord->user_id,
                'isFeedback' => $values[5] ?? $existingRecord->isFeedback,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new HistoriqueRealisationTache([
            'changement' => $values[0] ?? null,
            'dateModification' => $values[1] ?? null,
            'realisation_tache_id' => $values[2] ?? null,
            'user_id' => $values[3] ?? null,
            'reference' => $reference,
            'isFeedback' => $values[5] ?? null,
        ]);
    }
}
