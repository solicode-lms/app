<?php
// Gapp v3



namespace Modules\PkgApprentissage\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgApprentissage\Models\RealisationMicroCompetence;

class BaseRealisationMicroCompetenceImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?RealisationMicroCompetence
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return RealisationMicroCompetence::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?RealisationMicroCompetence
    {
        $values = array_values($row);
        $reference = $values[12] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'micro_competence_id' => $values[0] ?? $existingRecord->micro_competence_id,
                'apprenant_id' => $values[1] ?? $existingRecord->apprenant_id,
                'progression_cache' => $values[2] ?? $existingRecord->progression_cache,
                'note_cache' => $values[3] ?? $existingRecord->note_cache,
                'etat_realisation_micro_competence_id' => $values[4] ?? $existingRecord->etat_realisation_micro_competence_id,
                'bareme_cache' => $values[5] ?? $existingRecord->bareme_cache,
                'bareme_non_evalue_cache' => $values[6] ?? $existingRecord->bareme_non_evalue_cache,
                'commentaire_formateur' => $values[7] ?? $existingRecord->commentaire_formateur,
                'date_debut' => $values[8] ?? $existingRecord->date_debut,
                'date_fin' => $values[9] ?? $existingRecord->date_fin,
                'dernier_update' => $values[10] ?? $existingRecord->dernier_update,
                'realisation_competence_id' => $values[11] ?? $existingRecord->realisation_competence_id,
                'lien_livrable' => $values[13] ?? $existingRecord->lien_livrable,
                'progression_ideal_cache' => $values[14] ?? $existingRecord->progression_ideal_cache,
                'taux_rythme_cache' => $values[15] ?? $existingRecord->taux_rythme_cache,
                'pourcentage_non_valide_cache' => $values[16] ?? $existingRecord->pourcentage_non_valide_cache,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new RealisationMicroCompetence([
            'micro_competence_id' => $values[0] ?? null,
            'apprenant_id' => $values[1] ?? null,
            'progression_cache' => $values[2] ?? null,
            'note_cache' => $values[3] ?? null,
            'etat_realisation_micro_competence_id' => $values[4] ?? null,
            'bareme_cache' => $values[5] ?? null,
            'bareme_non_evalue_cache' => $values[6] ?? null,
            'commentaire_formateur' => $values[7] ?? null,
            'date_debut' => $values[8] ?? null,
            'date_fin' => $values[9] ?? null,
            'dernier_update' => $values[10] ?? null,
            'realisation_competence_id' => $values[11] ?? null,
            'reference' => $reference,
            'lien_livrable' => $values[13] ?? null,
            'progression_ideal_cache' => $values[14] ?? null,
            'taux_rythme_cache' => $values[15] ?? null,
            'pourcentage_non_valide_cache' => $values[16] ?? null,
        ]);
    }
}
