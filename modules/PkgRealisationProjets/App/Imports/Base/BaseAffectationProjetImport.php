<?php
// Gapp v3



namespace Modules\PkgRealisationProjets\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgRealisationProjets\Models\AffectationProjet;

class BaseAffectationProjetImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?AffectationProjet
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return AffectationProjet::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?AffectationProjet
    {
        $values = array_values($row);
        $reference = $values[11] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'projet_id' => $values[0] ?? $existingRecord->projet_id,
                'groupe_id' => $values[1] ?? $existingRecord->groupe_id,
                'sous_groupe_id' => $values[2] ?? $existingRecord->sous_groupe_id,
                'cache_date_lancement' => $values[3] ?? $existingRecord->cache_date_lancement,
                'annee_formation_id' => $values[4] ?? $existingRecord->annee_formation_id,
                'date_debut' => $values[5] ?? $existingRecord->date_debut,
                'date_fin_live_coding_collectif' => $values[6] ?? $existingRecord->date_fin_live_coding_collectif,
                'date_fin' => $values[7] ?? $existingRecord->date_fin,
                'seuil_blocage_minutes' => $values[8] ?? $existingRecord->seuil_blocage_minutes,
                'seuil_live_coding' => $values[9] ?? $existingRecord->seuil_live_coding,
                'is_formateur_evaluateur' => $values[10] ?? $existingRecord->is_formateur_evaluateur,
                'echelle_note_cible' => $values[12] ?? $existingRecord->echelle_note_cible,
                'description' => $values[14] ?? $existingRecord->description,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new AffectationProjet([
            'projet_id' => $values[0] ?? null,
            'groupe_id' => $values[1] ?? null,
            'sous_groupe_id' => $values[2] ?? null,
            'cache_date_lancement' => $values[3] ?? null,
            'annee_formation_id' => $values[4] ?? null,
            'date_debut' => $values[5] ?? null,
            'date_fin_live_coding_collectif' => $values[6] ?? null,
            'date_fin' => $values[7] ?? null,
            'seuil_blocage_minutes' => $values[8] ?? null,
            'seuil_live_coding' => $values[9] ?? null,
            'is_formateur_evaluateur' => $values[10] ?? null,
            'reference' => $reference,
            'echelle_note_cible' => $values[12] ?? null,
            'description' => $values[14] ?? null,
        ]);
    }
}
