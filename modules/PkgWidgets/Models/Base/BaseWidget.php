<?php
// Gapp v3

namespace Modules\PkgWidgets\Models\Base;

use App\Traits\HasDynamicContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Core\Models\BaseModel;
use Modules\Core\Models\SysColor;
use Modules\Core\Models\SysModel;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\WidgetUtilisateur;

/**
 * Classe de base générée par Gapp pour l'entité Widget.
 *
 * @gapp-version V3
 */
class BaseWidget extends BaseModel
{
    use HasFactory, HasDynamicContext;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->isOwnedByUser = false;
    }

    protected $fillable = [
        'ordre',
        'icon',
        'name',
        'label',
        'type',
        'section',
        'is_default_visible',
        'model_id',
        'color',
        'sys_color_id',
        'reference',
    ];

    protected $casts = [
        'type' => WidgetTypeEnum::class,
        'section' => WidgetSectionEnum::class,
        'is_default_visible' => 'boolean',
    ];

    public $manyToMany = [
        'Role' => ['relation' => 'roles', 'foreign_key' => 'role_id'],
    ];

    public $manyToOne = [
        'model' => [
            'model' => 'Modules\\Core\\Models\\SysModel',
            'relation' => 'model',
            'foreign_key' => 'model_id',
        ],
        'sysColor' => [
            'model' => 'Modules\\Core\\Models\\SysColor',
            'relation' => 'sysColor',
            'foreign_key' => 'sys_color_id',
        ],
    ];

    public function model(): BelongsTo
    {
        return $this->belongsTo(SysModel::class, 'model_id', 'id');
    }

    public function sysColor(): BelongsTo
    {
        return $this->belongsTo(SysColor::class, 'sys_color_id', 'id');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_widget');
    }

    public function widgetUtilisateurs(): HasMany
    {
        return $this->hasMany(WidgetUtilisateur::class, 'widget_id', 'id');
    }

    public function __toString()
    {
        return $this->name ?? '';
    }
}
