<?php
// Gapp v3



namespace Modules\PkgNotification\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgNotification\Models\Notification;

class BaseNotificationImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Notification
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Notification::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Notification
    {
        $values = array_values($row);
        $reference = $values[7] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'title' => $values[0] ?? $existingRecord->title,
                'type' => $values[1] ?? $existingRecord->type,
                'message' => $values[2] ?? $existingRecord->message,
                'sent_at' => $values[3] ?? $existingRecord->sent_at,
                'is_read' => $values[4] ?? $existingRecord->is_read,
                'user_id' => $values[5] ?? $existingRecord->user_id,
                'data' => $values[6] ?? $existingRecord->data,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Notification([
            'title' => $values[0] ?? null,
            'type' => $values[1] ?? null,
            'message' => $values[2] ?? null,
            'sent_at' => $values[3] ?? null,
            'is_read' => $values[4] ?? null,
            'user_id' => $values[5] ?? null,
            'data' => $values[6] ?? null,
        ]);
    }
}
