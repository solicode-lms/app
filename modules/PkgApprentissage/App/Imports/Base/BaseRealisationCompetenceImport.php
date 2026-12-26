<?php
// Gapp v3



namespace Modules\PkgApprentissage\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgApprentissage\Models\RealisationCompetence;

class BaseRealisationCompetenceImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?RealisationCompetence
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return RealisationCompetence::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?RealisationCompetence
    {
        $values = array_values($row);
        $reference = $values[12] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'competence_id' => $values[0] ?? $existingRecord->competence_id,
                'realisation_module_id' => $values[1] ?? $existingRecord->realisation_module_id,
                'apprenant_id' => $values[2] ?? $existingRecord->apprenant_id,
                'progression_cache' => $values[3] ?? $existingRecord->progression_cache,
                'note_cache' => $values[4] ?? $existingRecord->note_cache,
                'etat_realisation_competence_id' => $values[5] ?? $existingRecord->etat_realisation_competence_id,
                'bareme_cache' => $values[6] ?? $existingRecord->bareme_cache,
                'bareme_non_evalue_cache' => $values[7] ?? $existingRecord->bareme_non_evalue_cache,
                'dernier_update' => $values[8] ?? $existingRecord->dernier_update,
                'commentaire_formateur' => $values[9] ?? $existingRecord->commentaire_formateur,
                'date_debut' => $values[10] ?? $existingRecord->date_debut,
                'date_fin' => $values[11] ?? $existingRecord->date_fin,
                'progression_ideal_cache' => $values[13] ?? $existingRecord->progression_ideal_cache,
                'taux_rythme_cache' => $values[14] ?? $existingRecord->taux_rythme_cache,
                'pourcentage_non_valide_cache' => $values[15] ?? $existingRecord->pourcentage_non_valide_cache,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new RealisationCompetence([
            'competence_id' => $values[0] ?? null,
            'realisation_module_id' => $values[1] ?? null,
            'apprenant_id' => $values[2] ?? null,
            'progression_cache' => $values[3] ?? null,
            'note_cache' => $values[4] ?? null,
            'etat_realisation_competence_id' => $values[5] ?? null,
            'bareme_cache' => $values[6] ?? null,
            'bareme_non_evalue_cache' => $values[7] ?? null,
            'dernier_update' => $values[8] ?? null,
            'commentaire_formateur' => $values[9] ?? null,
            'date_debut' => $values[10] ?? null,
            'date_fin' => $values[11] ?? null,
            'reference' => $reference,
            'progression_ideal_cache' => $values[13] ?? null,
            'taux_rythme_cache' => $values[14] ?? null,
            'pourcentage_non_valide_cache' => $values[15] ?? null,
        ]);
    }
}
