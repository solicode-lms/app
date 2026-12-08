<?php
// Gapp v3



namespace Modules\PkgWidgets\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgWidgets\Models\SnapshotIndicateurRecherche;

class BaseSnapshotIndicateurRechercheImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?SnapshotIndicateurRecherche
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return SnapshotIndicateurRecherche::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?SnapshotIndicateurRecherche
    {
        $values = array_values($row);
        $reference = $values[0] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'code_indicateur' => $values[1] ?? $existingRecord->code_indicateur,
                'widget_reference' => $values[2] ?? $existingRecord->widget_reference,
                'periode_label' => $values[3] ?? $existingRecord->periode_label,
                'date_capture' => $values[4] ?? $existingRecord->date_capture,
                'valeur_calculee' => $values[5] ?? $existingRecord->valeur_calculee,
                'donnees_detail_json' => $values[6] ?? $existingRecord->donnees_detail_json,
                'taille_echantillon' => $values[7] ?? $existingRecord->taille_echantillon,
                'regle_appliquee' => $values[8] ?? $existingRecord->regle_appliquee,
                'etat_donnee' => $values[9] ?? $existingRecord->etat_donnee,
                'annee_formation_id' => $values[10] ?? $existingRecord->annee_formation_id,
                'filiere_id' => $values[11] ?? $existingRecord->filiere_id,
                'groupe_id' => $values[12] ?? $existingRecord->groupe_id,
                'projet_id' => $values[13] ?? $existingRecord->projet_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new SnapshotIndicateurRecherche([
            'reference' => $reference,
            'code_indicateur' => $values[1] ?? null,
            'widget_reference' => $values[2] ?? null,
            'periode_label' => $values[3] ?? null,
            'date_capture' => $values[4] ?? null,
            'valeur_calculee' => $values[5] ?? null,
            'donnees_detail_json' => $values[6] ?? null,
            'taille_echantillon' => $values[7] ?? null,
            'regle_appliquee' => $values[8] ?? null,
            'etat_donnee' => $values[9] ?? null,
            'annee_formation_id' => $values[10] ?? null,
            'filiere_id' => $values[11] ?? null,
            'groupe_id' => $values[12] ?? null,
            'projet_id' => $values[13] ?? null,
        ]);
    }
}
