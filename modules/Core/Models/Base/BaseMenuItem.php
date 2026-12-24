<?php
// Gapp v3


namespace Modules\Core\Models\Base;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Traits\OwnedByUser;
use App\Traits\HasDynamicContext;
use Modules\Core\Models\BaseModel;
use Modules\PkgAutorisation\Models\Role;
use Modules\Core\Models\MenuItem;
use Modules\Core\Models\SysModule;

/**
 * Classe BaseMenuItem
 * Cette classe sert de base pour le modèle MenuItem.
 */
class BaseMenuItem extends BaseModel
{
    use HasFactory, HasDynamicContext;

    /**
     * Eager-load par défaut les relations belongsTo listées dans manyToOne
     *
     * @var array
     */
    protected $with = [
      //  'role',
      //  'parent',
      //  'sysModule'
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
        'ordre', 'role_id', 'label', 'parent_id', 'icon', 'route_name', 'permission_name', 'is_active', 'sys_module_id', 'url_pattern', 'route_params', 'is_custom', 'reference'
    ];
    public $manyToOne = [
        'role' => [
            'model' => "Modules\\PkgAutorisation\\Models\\Role",
            'relation' => 'role' , 
            "foreign_key" => "role_id", 
            ],
        'parent' => [
            'model' => "Modules\\Core\\Models\\MenuItem",
            'relation' => 'parent' , 
            "foreign_key" => "parent_id", 
            ],
        'sysModule' => [
            'model' => "Modules\\Core\\Models\\SysModule",
            'relation' => 'sysModule' , 
            "foreign_key" => "sys_module_id", 
            ]
    ];


    /**
     * Relation BelongsTo pour Role.
     *
     * @return BelongsTo
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id', 'id');
    }
    /**
     * Relation BelongsTo pour MenuItem.
     *
     * @return BelongsTo
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id', 'id');
    }
    /**
     * Relation BelongsTo pour SysModule.
     *
     * @return BelongsTo
     */
    public function sysModule(): BelongsTo
    {
        return $this->belongsTo(SysModule::class, 'sys_module_id', 'id');
    }


    /**
     * Relation HasMany pour MenuItems.
     *
     * @return HasMany
     */
    public function parentIdMenuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id', 'id');
    }



    /**
     * Méthode __toString pour représenter le modèle sous forme de chaîne.
     *
     * @return string
     */
    public function __toString()
    {
        return $this->label ?? "";
    }
}
