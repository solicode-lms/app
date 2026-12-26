<?php
// Gapp v3



namespace Modules\PkgCompetences\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgCompetences\Models\Chapitre;

class BaseChapitreImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Chapitre
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Chapitre::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Chapitre
    {
        $values = array_values($row);
        $reference = $values[11] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'code' => $values[1] ?? $existingRecord->code,
                'nom' => $values[2] ?? $existingRecord->nom,
                'unite_apprentissage_id' => $values[3] ?? $existingRecord->unite_apprentissage_id,
                'duree_en_heure' => $values[4] ?? $existingRecord->duree_en_heure,
                'isOfficiel' => $values[5] ?? $existingRecord->isOfficiel,
                'lien' => $values[6] ?? $existingRecord->lien,
                'description' => $values[7] ?? $existingRecord->description,
                'etape' => $values[8] ?? $existingRecord->etape,
                'type_chapitre' => $values[9] ?? $existingRecord->type_chapitre,
                'formateur_id' => $values[10] ?? $existingRecord->formateur_id,
                'is_imitation_ua' => $values[12] ?? $existingRecord->is_imitation_ua,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Chapitre([
            'ordre' => $values[0] ?? null,
            'code' => $values[1] ?? null,
            'nom' => $values[2] ?? null,
            'unite_apprentissage_id' => $values[3] ?? null,
            'duree_en_heure' => $values[4] ?? null,
            'isOfficiel' => $values[5] ?? null,
            'lien' => $values[6] ?? null,
            'description' => $values[7] ?? null,
            'etape' => $values[8] ?? null,
            'type_chapitre' => $values[9] ?? null,
            'formateur_id' => $values[10] ?? null,
            'reference' => $reference,
            'is_imitation_ua' => $values[12] ?? null,
        ]);
    }
}
