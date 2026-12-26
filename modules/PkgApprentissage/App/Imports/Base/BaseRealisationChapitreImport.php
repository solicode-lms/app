<?php
// Gapp v3



namespace Modules\PkgApprentissage\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgApprentissage\Models\RealisationChapitre;

class BaseRealisationChapitreImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?RealisationChapitre
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return RealisationChapitre::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?RealisationChapitre
    {
        $values = array_values($row);
        $reference = $values[8] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'chapitre_id' => $values[0] ?? $existingRecord->chapitre_id,
                'etat_realisation_chapitre_id' => $values[1] ?? $existingRecord->etat_realisation_chapitre_id,
                'date_debut' => $values[2] ?? $existingRecord->date_debut,
                'date_fin' => $values[3] ?? $existingRecord->date_fin,
                'dernier_update' => $values[4] ?? $existingRecord->dernier_update,
                'realisation_ua_id' => $values[5] ?? $existingRecord->realisation_ua_id,
                'realisation_tache_id' => $values[6] ?? $existingRecord->realisation_tache_id,
                'commentaire_formateur' => $values[7] ?? $existingRecord->commentaire_formateur,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new RealisationChapitre([
            'chapitre_id' => $values[0] ?? null,
            'etat_realisation_chapitre_id' => $values[1] ?? null,
            'date_debut' => $values[2] ?? null,
            'date_fin' => $values[3] ?? null,
            'dernier_update' => $values[4] ?? null,
            'realisation_ua_id' => $values[5] ?? null,
            'realisation_tache_id' => $values[6] ?? null,
            'commentaire_formateur' => $values[7] ?? null,
            'reference' => $reference,
        ]);
    }
}
