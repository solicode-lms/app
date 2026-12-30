<?php
// Gapp v3



namespace Modules\PkgSessions\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgSessions\Models\WorkflowValidationSession;

class BaseWorkflowValidationSessionImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?WorkflowValidationSession
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return WorkflowValidationSession::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?WorkflowValidationSession
    {
        $values = array_values($row);
        $reference = $values[10] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'ordre' => $values[0] ?? $existingRecord->ordre,
                'code' => $values[1] ?? $existingRecord->code,
                'titre' => $values[2] ?? $existingRecord->titre,
                'cible' => $values[3] ?? $existingRecord->cible,
                'roles_autorises' => $values[4] ?? $existingRecord->roles_autorises,
                'is_obligatoire_affectation' => $values[5] ?? $existingRecord->is_obligatoire_affectation,
                'statut_proposition' => $values[6] ?? $existingRecord->statut_proposition,
                'is_active' => $values[7] ?? $existingRecord->is_active,
                'propose_par_user_id' => $values[8] ?? $existingRecord->propose_par_user_id,
                'description' => $values[9] ?? $existingRecord->description,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new WorkflowValidationSession([
            'ordre' => $values[0] ?? null,
            'code' => $values[1] ?? null,
            'titre' => $values[2] ?? null,
            'cible' => $values[3] ?? null,
            'roles_autorises' => $values[4] ?? null,
            'is_obligatoire_affectation' => $values[5] ?? null,
            'statut_proposition' => $values[6] ?? null,
            'is_active' => $values[7] ?? null,
            'propose_par_user_id' => $values[8] ?? null,
            'description' => $values[9] ?? null,
            'reference' => $reference,
        ]);
    }
}
