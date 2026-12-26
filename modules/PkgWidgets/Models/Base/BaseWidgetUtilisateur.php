<?php
// Gapp v3


namespace Modules\PkgWidgets\Models\Base;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\OwnedByUser;
use App\Traits\HasDynamicContext;
use Modules\Core\Models\BaseModel;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Models\Widget;

/**
 * Classe BaseWidgetUtilisateur
 * Cette classe sert de base pour le modèle WidgetUtilisateur.
 */
class BaseWidgetUtilisateur extends BaseModel
{
    use HasFactory, HasDynamicContext, OwnedByUser;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'user',
      //  'widget'
    ];


    public function __construct(array $attributes = []) {
        parent::__construct($attributes); 
        $this->isOwnedByUser =  true;
        $this->ownerRelationPath = "user,user,user,user,user";
    }

    
    /**
     * Les attributs remplissables pour le modèle.
     *
     * @var array
     */
    protected $fillable = [
        'ordre', 'user_id', 'widget_id', 'titre', 'sous_titre', 'visible', 'is_expanded', 'parametres'
    ];
    public $manyToOne = [
        'user' => [
            'model' => "Modules\\PkgAutorisation\\Models\\User",
            'relation' => 'user' , 
            "foreign_key" => "user_id", 
            ],
        'widget' => [
            'model' => "Modules\\PkgWidgets\\Models\\Widget",
            'relation' => 'widget' , 
            "foreign_key" => "widget_id", 
            ]
    ];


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
     * Relation BelongsTo pour Widget.
     *
     * @return BelongsTo
     */
    public function widget(): BelongsTo
    {
        return $this->belongsTo(Widget::class, 'widget_id', 'id');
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
