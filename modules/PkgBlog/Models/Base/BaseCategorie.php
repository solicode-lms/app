<?php
// Gapp v3

namespace Modules\PkgBlog\Models\Base;

use App\Traits\HasDynamicContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Core\Models\BaseModel;
use Modules\PkgBlog\Models\Article;

/**
 * Classe de base générée par Gapp pour le modèle Categorie.
 *
 * @gapp-version V3
 */
class BaseCategorie extends BaseModel
{
    use HasFactory, HasDynamicContext;

    /**
     * Attributs remplissables pour le modèle Categorie.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'nom',
        'description',
        'reference',
    ];

    /**
     * Relation HasMany vers Article.
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'categorie_id', 'id');
    }

    /**
     * Représentation textuelle de la catégorie.
     */
    public function __toString(): string
    {
        return $this->nom ?? '';
    }
}
