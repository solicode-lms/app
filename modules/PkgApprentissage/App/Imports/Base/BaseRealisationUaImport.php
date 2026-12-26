<?php
// Gapp v3



namespace Modules\PkgApprentissage\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgApprentissage\Models\RealisationUa;

class BaseRealisationUaImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?RealisationUa
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return RealisationUa::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?RealisationUa
    {
        $values = array_values($row);
        $reference = $values[13] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'unite_apprentissage_id' => $values[0] ?? $existingRecord->unite_apprentissage_id,
                'realisation_micro_competence_id' => $values[1] ?? $existingRecord->realisation_micro_competence_id,
                'etat_realisation_ua_id' => $values[2] ?? $existingRecord->etat_realisation_ua_id,
                'progression_cache' => $values[3] ?? $existingRecord->progression_cache,
                'note_cache' => $values[4] ?? $existingRecord->note_cache,
                'bareme_cache' => $values[5] ?? $existingRecord->bareme_cache,
                'bareme_non_evalue_cache' => $values[6] ?? $existingRecord->bareme_non_evalue_cache,
                'note_cc_cache' => $values[7] ?? $existingRecord->note_cc_cache,
                'date_debut' => $values[8] ?? $existingRecord->date_debut,
                'bareme_cc_cache' => $values[9] ?? $existingRecord->bareme_cc_cache,
                'date_fin' => $values[10] ?? $existingRecord->date_fin,
                'dernier_update' => $values[11] ?? $existingRecord->dernier_update,
                'commentaire_formateur' => $values[12] ?? $existingRecord->commentaire_formateur,
                'progression_ideal_cache' => $values[14] ?? $existingRecord->progression_ideal_cache,
                'pourcentage_non_valide_cache' => $values[15] ?? $existingRecord->pourcentage_non_valide_cache,
                'taux_rythme_cache' => $values[16] ?? $existingRecord->taux_rythme_cache,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new RealisationUa([
            'unite_apprentissage_id' => $values[0] ?? null,
            'realisation_micro_competence_id' => $values[1] ?? null,
            'etat_realisation_ua_id' => $values[2] ?? null,
            'progression_cache' => $values[3] ?? null,
            'note_cache' => $values[4] ?? null,
            'bareme_cache' => $values[5] ?? null,
            'bareme_non_evalue_cache' => $values[6] ?? null,
            'note_cc_cache' => $values[7] ?? null,
            'date_debut' => $values[8] ?? null,
            'bareme_cc_cache' => $values[9] ?? null,
            'date_fin' => $values[10] ?? null,
            'dernier_update' => $values[11] ?? null,
            'commentaire_formateur' => $values[12] ?? null,
            'reference' => $reference,
            'progression_ideal_cache' => $values[14] ?? null,
            'pourcentage_non_valide_cache' => $values[15] ?? null,
            'taux_rythme_cache' => $values[16] ?? null,
        ]);
    }
}
