<?php
// Gapp v3



namespace Modules\PkgNotification\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgNotification\Models\DiscussionMessage;

class BaseDiscussionMessageImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?DiscussionMessage
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return DiscussionMessage::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?DiscussionMessage
    {
        $values = array_values($row);
        $reference = $values[3] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'discussion_id' => $values[0] ?? $existingRecord->discussion_id,
                'user_id' => $values[1] ?? $existingRecord->user_id,
                'contenu' => $values[2] ?? $existingRecord->contenu,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new DiscussionMessage([
            'discussion_id' => $values[0] ?? null,
            'user_id' => $values[1] ?? null,
            'contenu' => $values[2] ?? null,
            'reference' => $reference,
        ]);
    }
}
