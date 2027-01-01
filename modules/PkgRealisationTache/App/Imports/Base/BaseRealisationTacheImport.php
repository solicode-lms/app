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
        $reference = $values[3] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'dateDebut' => $values[0] ?? $existingRecord->dateDebut,
                'dateFin' => $values[1] ?? $existingRecord->dateFin,
                'is_parallel_allowed' => $values[2] ?? $existingRecord->is_parallel_allowed,
                'realisation_projet_id' => $values[4] ?? $existingRecord->realisation_projet_id,
                'tache_id' => $values[5] ?? $existingRecord->tache_id,
                'etat_realisation_tache_id' => $values[6] ?? $existingRecord->etat_realisation_tache_id,
                'note' => $values[7] ?? $existingRecord->note,
                'is_live_coding' => $values[8] ?? $existingRecord->is_live_coding,
                'cache_nombre_revisions' => $values[9] ?? $existingRecord->cache_nombre_revisions,
                'is_rattrapage' => $values[10] ?? $existingRecord->is_rattrapage,
                'cache_date_entree_file' => $values[11] ?? $existingRecord->cache_date_entree_file,
                'remarques_formateur' => $values[12] ?? $existingRecord->remarques_formateur,
                'remarque_evaluateur' => $values[13] ?? $existingRecord->remarque_evaluateur,
                'cache_date_debut_live_coding' => $values[14] ?? $existingRecord->cache_date_debut_live_coding,
                'remarques_apprenant' => $values[15] ?? $existingRecord->remarques_apprenant,
                'cache_delai_attente_minutes' => $values[16] ?? $existingRecord->cache_delai_attente_minutes,
                'cache_session_live_coding_id' => $values[17] ?? $existingRecord->cache_session_live_coding_id,
                'tache_affectation_id' => $values[18] ?? $existingRecord->tache_affectation_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new RealisationTache([
            'dateDebut' => $values[0] ?? null,
            'dateFin' => $values[1] ?? null,
            'is_parallel_allowed' => $values[2] ?? null,
            'reference' => $reference,
            'realisation_projet_id' => $values[4] ?? null,
            'tache_id' => $values[5] ?? null,
            'etat_realisation_tache_id' => $values[6] ?? null,
            'note' => $values[7] ?? null,
            'is_live_coding' => $values[8] ?? null,
            'cache_nombre_revisions' => $values[9] ?? null,
            'is_rattrapage' => $values[10] ?? null,
            'cache_date_entree_file' => $values[11] ?? null,
            'remarques_formateur' => $values[12] ?? null,
            'remarque_evaluateur' => $values[13] ?? null,
            'cache_date_debut_live_coding' => $values[14] ?? null,
            'remarques_apprenant' => $values[15] ?? null,
            'cache_delai_attente_minutes' => $values[16] ?? null,
            'cache_session_live_coding_id' => $values[17] ?? null,
            'tache_affectation_id' => $values[18] ?? null,
        ]);
    }
}
