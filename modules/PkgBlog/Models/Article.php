<?php

namespace Modules\PkgBlog\Models;

use Illuminate\Support\Str;
use Modules\PkgBlog\Models\Base\BaseArticle;

/**
 * Classe Article étendant BaseArticle pour les comportements métier V3.
 */
class Article extends BaseArticle
{
    /**
     * Génère une référence unique lisible à partir du titre de l'article.
     *
     * Surchargée par rapport à HasReference::generateReference() afin d'obtenir
     * un identifiant préfixé et slugifié sans altérer la classe BaseArticle.
     */
    public function generateReference(): string
    {
        $slug = Str::slug((string) $this->titre);

        return 'art-' . ($slug !== '' ? $slug : 'item') . '-' . Str::lower(Str::random(6));
    }
}
