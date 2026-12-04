<?php

namespace Modules\PkgBlog\Models;

use Illuminate\Support\Str;
use Modules\PkgBlog\Models\Base\BaseCategorie;

/**
 * Classe Categorie étendant BaseCategorie pour les comportements métier V3.
 */
class Categorie extends BaseCategorie
{
    /**
     * Génère une référence unique lisible à partir du nom de la catégorie.
     *
     * Surchargée par rapport à HasReference::generateReference() afin d'obtenir
     * un identifiant préfixé et slugifié sans altérer la classe BaseCategorie.
     */
    public function generateReference(): string
    {
        $slug = Str::slug((string) $this->nom);

        return 'cat-' . ($slug !== '' ? $slug : 'item') . '-' . Str::lower(Str::random(6));
    }
}
