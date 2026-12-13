<?php
// Gapp v3



namespace Modules\PkgSessions\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgSessions\Models\SessionFormation;

class BaseSessionFormationImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?SessionFormation
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return SessionFormation::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?SessionFormation
    {
        $values = array_values($row);
        $reference = $values[16] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'titre' => $values[1] ?? $existingRecord->titre,
                'code' => $values[2] ?? $existingRecord->code,
                'thematique' => $values[3] ?? $existingRecord->thematique,
                'filiere_id' => $values[4] ?? $existingRecord->filiere_id,
                'objectifs_pedagogique' => $values[5] ?? $existingRecord->objectifs_pedagogique,
                'titre_prototype' => $values[6] ?? $existingRecord->titre_prototype,
                'description_prototype' => $values[7] ?? $existingRecord->description_prototype,
                'contraintes_prototype' => $values[8] ?? $existingRecord->contraintes_prototype,
                'titre_projet' => $values[9] ?? $existingRecord->titre_projet,
                'description_projet' => $values[10] ?? $existingRecord->description_projet,
                'contraintes_projet' => $values[11] ?? $existingRecord->contraintes_projet,
                'remarques' => $values[12] ?? $existingRecord->remarques,
                'date_debut' => $values[13] ?? $existingRecord->date_debut,
                'date_fin' => $values[14] ?? $existingRecord->date_fin,
                'jour_feries_vacances' => $values[15] ?? $existingRecord->jour_feries_vacances,
                'annee_formation_id' => $values[17] ?? $existingRecord->annee_formation_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new SessionFormation([
            'ordre' => $values[0] ?? null,
            'titre' => $values[1] ?? null,
            'code' => $values[2] ?? null,
            'thematique' => $values[3] ?? null,
            'filiere_id' => $values[4] ?? null,
            'objectifs_pedagogique' => $values[5] ?? null,
            'titre_prototype' => $values[6] ?? null,
            'description_prototype' => $values[7] ?? null,
            'contraintes_prototype' => $values[8] ?? null,
            'titre_projet' => $values[9] ?? null,
            'description_projet' => $values[10] ?? null,
            'contraintes_projet' => $values[11] ?? null,
            'remarques' => $values[12] ?? null,
            'date_debut' => $values[13] ?? null,
            'date_fin' => $values[14] ?? null,
            'jour_feries_vacances' => $values[15] ?? null,
            'reference' => $reference,
            'annee_formation_id' => $values[17] ?? null,
        ]);
    }
}
