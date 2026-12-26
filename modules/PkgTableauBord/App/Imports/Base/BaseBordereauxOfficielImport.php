<?php
// Gapp v3



namespace Modules\PkgTableauBord\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgTableauBord\Models\BordereauxOfficiel;

class BaseBordereauxOfficielImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?BordereauxOfficiel
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return BordereauxOfficiel::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?BordereauxOfficiel
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'module_id' => $values[1] ?? $existingRecord->module_id,
                'groupe_id' => $values[2] ?? $existingRecord->groupe_id,
                'annee_formation_id' => $values[3] ?? $existingRecord->annee_formation_id,
                'nb_apprenants' => $values[4] ?? $existingRecord->nb_apprenants,
                'taux_conformite_calcul' => $values[5] ?? $existingRecord->taux_conformite_calcul,
                'statut' => $values[6] ?? $existingRecord->statut,
                'date_scellement' => $values[7] ?? $existingRecord->date_scellement,
                'hash_signature' => $values[8] ?? $existingRecord->hash_signature,
                'genere_par_user_id' => $values[9] ?? $existingRecord->genere_par_user_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new BordereauxOfficiel([
            'reference' => $reference,
            'module_id' => $values[1] ?? null,
            'groupe_id' => $values[2] ?? null,
            'annee_formation_id' => $values[3] ?? null,
            'nb_apprenants' => $values[4] ?? null,
            'taux_conformite_calcul' => $values[5] ?? null,
            'statut' => $values[6] ?? null,
            'date_scellement' => $values[7] ?? null,
            'hash_signature' => $values[8] ?? null,
            'genere_par_user_id' => $values[9] ?? null,
        ]);
    }
}
