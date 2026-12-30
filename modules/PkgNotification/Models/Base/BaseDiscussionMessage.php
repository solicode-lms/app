<?php
// Gapp v3


namespace Modules\PkgNotification\Models\Base;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\OwnedByUser;
use App\Traits\HasDynamicContext;
use Modules\Core\Models\BaseModel;
use Modules\PkgNotification\Models\Discussion;
use Modules\PkgAutorisation\Models\User;

/**
 * Classe BaseDiscussionMessage
 * Cette classe sert de base pour le modèle DiscussionMessage.
 */
class BaseDiscussionMessage extends BaseModel
{
    use HasFactory, HasDynamicContext;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'discussion',
      //  'user'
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
        'discussion_id', 'user_id', 'contenu', 'reference'
    ];
    public $manyToOne = [
        'discussion' => [
            'model' => "Modules\\PkgNotification\\Models\\Discussion",
            'relation' => 'discussion' , 
            "foreign_key" => "discussion_id", 
            ],
        'user' => [
            'model' => "Modules\\PkgAutorisation\\Models\\User",
            'relation' => 'user' , 
            "foreign_key" => "user_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour Discussion.
     *
     * @return BelongsTo
     */
    public function discussion(): BelongsTo
    {
        return $this->belongsTo(Discussion::class, 'discussion_id', 'id');
    }
    /**
     * Relation BelongsTo pour User.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }





    /**
     * Méthode __toString pour représenter le modèle sous forme de chaîne.
     *
     * @return string
     */
    public function __toString()
    {
        return $this->reference ?? "";
    }
}
