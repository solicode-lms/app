<?php
// Gapp v3



namespace Modules\PkgCreationTache\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgCreationTache\Models\Tache;

class BaseTacheImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Tache
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Tache::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Tache
    {
        $values = array_values($row);
        $reference = $values[7] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'priorite' => $values[1] ?? $existingRecord->priorite,
                'titre' => $values[2] ?? $existingRecord->titre,
                'projet_id' => $values[3] ?? $existingRecord->projet_id,
                'description' => $values[4] ?? $existingRecord->description,
                'dateDebut' => $values[5] ?? $existingRecord->dateDebut,
                'dateFin' => $values[6] ?? $existingRecord->dateFin,
                'note' => $values[8] ?? $existingRecord->note,
                'equipe_projet_id' => $values[9] ?? $existingRecord->equipe_projet_id,
                'phase_projet_id' => $values[10] ?? $existingRecord->phase_projet_id,
                'is_live_coding_task' => $values[11] ?? $existingRecord->is_live_coding_task,
                'phase_evaluation_id' => $values[12] ?? $existingRecord->phase_evaluation_id,
                'chapitre_id' => $values[13] ?? $existingRecord->chapitre_id,
                'seuil_live_coding' => $values[14] ?? $existingRecord->seuil_live_coding,
                'mobilisation_ua_id' => $values[16] ?? $existingRecord->mobilisation_ua_id,
                'projet_origine_note_id' => $values[17] ?? $existingRecord->projet_origine_note_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Tache([
            'ordre' => $values[0] ?? null,
            'priorite' => $values[1] ?? null,
            'titre' => $values[2] ?? null,
            'projet_id' => $values[3] ?? null,
            'description' => $values[4] ?? null,
            'dateDebut' => $values[5] ?? null,
            'dateFin' => $values[6] ?? null,
            'reference' => $reference,
            'note' => $values[8] ?? null,
            'equipe_projet_id' => $values[9] ?? null,
            'phase_projet_id' => $values[10] ?? null,
            'is_live_coding_task' => $values[11] ?? null,
            'phase_evaluation_id' => $values[12] ?? null,
            'chapitre_id' => $values[13] ?? null,
            'seuil_live_coding' => $values[14] ?? null,
            'mobilisation_ua_id' => $values[16] ?? null,
            'projet_origine_note_id' => $values[17] ?? null,
        ]);
    }
}
