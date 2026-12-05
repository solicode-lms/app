<?php
// Gapp v3

namespace Modules\PkgBlog\Models\Base;

use App\Traits\HasDynamicContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Core\Models\BaseModel;
use Modules\PkgBlog\Models\Categorie;
use Modules\PkgBlog\Models\Tag;

/**
 * Classe de base générée par Gapp pour le modèle Article.
 *
 * @gapp-version V3
 */
class BaseArticle extends BaseModel
{
    use HasFactory, HasDynamicContext;

    /**
     * Attributs remplissables pour le modèle Article.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'titre',
        'contenu',
        'est_publie',
        'date_publication',
        'categorie_id',
        'reference',
    ];

    public $manyToMany = [
        'Tag' => ['relation' => 'tags', 'foreign_key' => 'tag_id'],
    ];

    public $manyToOne = [
        'categorie' => [
            'model' => Categorie::class,
            'relation' => 'categorie',
            'foreign_key' => 'categorie_id',
        ],
    ];

    /**
     * Relation BelongsTo vers Categorie.
     */
    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class, 'categorie_id', 'id');
    }

    /**
     * Relation ManyToMany vers Tag.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'article_tag');
    }

    /**
     * Représentation textuelle de l'article.
     */
    public function __toString(): string
    {
        return $this->titre ?? '';
    }
}
