<?php
// Gapp v3



namespace Modules\PkgBlog\App\Imports\Base;

use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\PkgBlog\Models\Article;

class BaseArticleImport implements ToModel, WithHeadingRow
{
    /**
     * Vérifie si un enregistrement avec la même référence existe.
     */
    private function findExistingRecord(?string $reference): ?Article
    {
        if ($reference === null || $reference === '') {
            return null;
        }

        return Article::where('reference', $reference)->first();
    }

    /**
     * Crée ou met à jour un enregistrement à partir d'une ligne importée.
     *
     * @param array<string, mixed> $row
     */
    public function model(array $row): ?Article
    {
        $values = array_values($row);
        $reference = $values[5] ?? null;
        $existingRecord = $this->findExistingRecord($reference);

        if ($existingRecord) {
            $existingRecord->update([
                'titre' => $values[0] ?? $existingRecord->titre,
                'contenu' => $values[1] ?? $existingRecord->contenu,
                'est_publie' => $values[2] ?? $existingRecord->est_publie,
                'date_publication' => $values[3] ?? $existingRecord->date_publication,
                'categorie_id' => $values[4] ?? $existingRecord->categorie_id,
            ]);

            Log::info("Mise à jour réussie pour la référence : {$reference}");

            return null;
        }

        return new Article([
            'titre' => $values[0] ?? null,
            'contenu' => $values[1] ?? null,
            'est_publie' => $values[2] ?? null,
            'date_publication' => $values[3] ?? null,
            'categorie_id' => $values[4] ?? null,
            'reference' => $reference,
        ]);
    }
}
