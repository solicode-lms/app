<?php
// Ce fichier est maintenu par ESSARRAJ Fouad


namespace Modules\PkgBlog\Models\Base;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\OwnedByUser;
use App\Traits\HasDynamicContext;
use Modules\Core\Models\BaseModel;
use Modules\PkgBlog\Models\Categorie;
use Modules\PkgBlog\Models\Tag;

/**
 * Classe BaseArticle
 * Cette classe sert de base pour le modèle Article.
 */
class BaseArticle extends BaseModel
{
    use HasFactory, HasDynamicContext;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'categorie'
    ];


    public function __construct(array $attributes = []) {
        parent::__construct($attributes); 
        $this->isOwnedByUser =  false;
    }

    
    /**
     * Les attributs remplissables pour le modèle.
     *
     * @var array
     */
    protected $fillable = [
        'titre', 'contenu', 'est_publie', 'date_publication', 'categorie_id', 'reference'
    ];
    public $manyToMany = [
        'Tag' => ['relation' => 'tags' , "foreign_key" => "tag_id" ]
    ];
    public $manyToOne = [
        'categorie' => [
            'model' => "Modules\\PkgBlog\\Models\\Categorie",
            'relation' => 'categorie' , 
            "foreign_key" => "categorie_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour Categorie.
     *
     * @return BelongsTo
     */
    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class, 'categorie_id', 'id');
    }

    /**
     * Relation ManyToMany pour Tags.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'article_tag');
    }




    /**
     * Méthode __toString pour représenter le modèle sous forme de chaîne.
     *
     * @return string
     */
    public function __toString()
    {
        return $this->titre ?? "";
    }
}
