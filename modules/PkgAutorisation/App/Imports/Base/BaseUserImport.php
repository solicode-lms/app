<?php
// Gapp v3



namespace Modules\PkgAutorisation\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgAutorisation\Models\User;

class BaseUserImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?User
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return User::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?User
    {
        $values = array_values($row);
        $reference = $values[6] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'name' => $values[0] ?? $existingRecord->name,
                'email' => $values[1] ?? $existingRecord->email,
                'email_verified_at' => $values[2] ?? $existingRecord->email_verified_at,
                'password' => $values[3] ?? $existingRecord->password,
                'must_change_password' => $values[4] ?? $existingRecord->must_change_password,
                'remember_token' => $values[5] ?? $existingRecord->remember_token,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new User([
            'name' => $values[0] ?? null,
            'email' => $values[1] ?? null,
            'email_verified_at' => $values[2] ?? null,
            'password' => $values[3] ?? null,
            'must_change_password' => $values[4] ?? null,
            'remember_token' => $values[5] ?? null,
            'reference' => $reference,
        ]);
    }
}
