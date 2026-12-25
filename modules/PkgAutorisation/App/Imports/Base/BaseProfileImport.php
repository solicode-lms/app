<?php
// Gapp v3



namespace Modules\PkgAutorisation\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgAutorisation\Models\Profile;

class BaseProfileImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Profile
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Profile::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Profile
    {
        $values = array_values($row);
        $reference = $values[5] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'user_id' => $values[0] ?? $existingRecord->user_id,
                'phone' => $values[1] ?? $existingRecord->phone,
                'address' => $values[2] ?? $existingRecord->address,
                'profile_picture' => $values[3] ?? $existingRecord->profile_picture,
                'bio' => $values[4] ?? $existingRecord->bio,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Profile([
            'user_id' => $values[0] ?? null,
            'phone' => $values[1] ?? null,
            'address' => $values[2] ?? null,
            'profile_picture' => $values[3] ?? null,
            'bio' => $values[4] ?? null,
        ]);
    }
}
