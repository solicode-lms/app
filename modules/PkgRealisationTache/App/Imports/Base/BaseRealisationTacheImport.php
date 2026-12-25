<?php
// Gapp v3



namespace Modules\PkgRealisationTache\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgRealisationTache\Models\RealisationTache;

class BaseRealisationTacheImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?RealisationTache
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return RealisationTache::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?RealisationTache
    {
        $values = array_values($row);
        $reference = $values[16] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'tache_id' => $values[0] ?? $existingRecord->tache_id,
                'etat_realisation_tache_id' => $values[1] ?? $existingRecord->etat_realisation_tache_id,
                'realisation_projet_id' => $values[2] ?? $existingRecord->realisation_projet_id,
                'dateDebut' => $values[3] ?? $existingRecord->dateDebut,
                'dateFin' => $values[4] ?? $existingRecord->dateFin,
                'remarque_evaluateur' => $values[5] ?? $existingRecord->remarque_evaluateur,
                'note' => $values[6] ?? $existingRecord->note,
                'is_live_coding' => $values[7] ?? $existingRecord->is_live_coding,
                'cache_nombre_revisions' => $values[8] ?? $existingRecord->cache_nombre_revisions,
                'cache_date_entree_file' => $values[9] ?? $existingRecord->cache_date_entree_file,
                'remarques_formateur' => $values[10] ?? $existingRecord->remarques_formateur,
                'cache_date_debut_live_coding' => $values[11] ?? $existingRecord->cache_date_debut_live_coding,
                'remarques_apprenant' => $values[12] ?? $existingRecord->remarques_apprenant,
                'cache_delai_attente_minutes' => $values[13] ?? $existingRecord->cache_delai_attente_minutes,
                'cache_session_live_coding_id' => $values[14] ?? $existingRecord->cache_session_live_coding_id,
                'tache_affectation_id' => $values[15] ?? $existingRecord->tache_affectation_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new RealisationTache([
            'tache_id' => $values[0] ?? null,
            'etat_realisation_tache_id' => $values[1] ?? null,
            'realisation_projet_id' => $values[2] ?? null,
            'dateDebut' => $values[3] ?? null,
            'dateFin' => $values[4] ?? null,
            'remarque_evaluateur' => $values[5] ?? null,
            'note' => $values[6] ?? null,
            'is_live_coding' => $values[7] ?? null,
            'cache_nombre_revisions' => $values[8] ?? null,
            'cache_date_entree_file' => $values[9] ?? null,
            'remarques_formateur' => $values[10] ?? null,
            'cache_date_debut_live_coding' => $values[11] ?? null,
            'remarques_apprenant' => $values[12] ?? null,
            'cache_delai_attente_minutes' => $values[13] ?? null,
            'cache_session_live_coding_id' => $values[14] ?? null,
            'tache_affectation_id' => $values[15] ?? null,
            'reference' => $reference,
        ]);
    }
}
