<?php

namespace Modules\PkgBlog\Database\Seeders;

use Modules\PkgBlog\Database\Seeders\Base\BaseArticleSeeder;
use Modules\PkgBlog\Models\Categorie;
use Modules\PkgBlog\Models\Tag;
use Modules\PkgBlog\Services\ArticleService;

class ArticleSeeder extends BaseArticleSeeder
{
    /**
     * Surchargée par rapport à BaseArticleSeeder pour corriger la résolution des tags
     * (BaseArticleSeeder interroge Role au lieu de Tag) tout en conservant Base/ intact.
     */
    public function seedFromCsv(): void
    {
        $filePath = base_path('modules/PkgBlog/Database/data/articles.csv');

        if (!file_exists($filePath) || filesize($filePath) === 0) {
            return;
        }

        $csvFile = fopen($filePath, 'r');
        if (!$csvFile) {
            return;
        }

        $headers = fgetcsv($csvFile);
        if (!$headers) {
            fclose($csvFile);
            return;
        }

        $articleService = new ArticleService();

        while (($data = fgetcsv($csvFile)) !== false) {
            if (count($data) !== count($headers)) {
                continue;
            }

            $row = array_combine($headers, $data);
            if (!$row) {
                continue;
            }

            $categorieId = null;
            if (!empty($row['categorie_reference'])) {
                $categorieId = Categorie::where('reference', $row['categorie_reference'])->value('id');
            }

            $articleData = [
                'titre' => isset($row['titre']) && $row['titre'] !== '' ? $row['titre'] : null,
                'contenu' => isset($row['contenu']) && $row['contenu'] !== '' ? $row['contenu'] : null,
                'est_publie' => isset($row['est_publie']) && $row['est_publie'] !== '' ? (bool) $row['est_publie'] : false,
                'date_publication' => isset($row['date_publication']) && $row['date_publication'] !== '' ? $row['date_publication'] : null,
                'categorie_id' => $categorieId,
                'reference' => $row['reference'] ?? null,
            ];

            if (!empty($row['reference'])) {
                $article = $articleService->updateOrCreate(['reference' => $row['reference']], $articleData);
            } else {
                $article = $articleService->create($articleData);
            }

            if ($article && !empty($row['tags'])) {
                $tagReferences = array_filter(array_map('trim', explode('|', $row['tags'])));
                $tagIds = Tag::whereIn('reference', $tagReferences)->pluck('id')->toArray();

                if (!empty($tagIds)) {
                    $article->tags()->sync($tagIds);
                    $article->touch();
                }
            }
        }

        fclose($csvFile);
    }
}
