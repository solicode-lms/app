<?php
// Gapp v3



namespace Modules\PkgCreationProjet\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgCreationProjet\Models\MobilisationUa;

class BaseMobilisationUaImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?MobilisationUa
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return MobilisationUa::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?MobilisationUa
    {
        $values = array_values($row);
        $reference = $values[7] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'unite_apprentissage_id' => $values[0] ?? $existingRecord->unite_apprentissage_id,
                'bareme_evaluation_prototype' => $values[1] ?? $existingRecord->bareme_evaluation_prototype,
                'bareme_evaluation_projet' => $values[2] ?? $existingRecord->bareme_evaluation_projet,
                'criteres_evaluation_prototype' => $values[3] ?? $existingRecord->criteres_evaluation_prototype,
                'criteres_evaluation_projet' => $values[4] ?? $existingRecord->criteres_evaluation_projet,
                'description' => $values[5] ?? $existingRecord->description,
                'projet_id' => $values[6] ?? $existingRecord->projet_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new MobilisationUa([
            'unite_apprentissage_id' => $values[0] ?? null,
            'bareme_evaluation_prototype' => $values[1] ?? null,
            'bareme_evaluation_projet' => $values[2] ?? null,
            'criteres_evaluation_prototype' => $values[3] ?? null,
            'criteres_evaluation_projet' => $values[4] ?? null,
            'description' => $values[5] ?? null,
            'projet_id' => $values[6] ?? null,
            'reference' => $reference,
        ]);
    }
}
