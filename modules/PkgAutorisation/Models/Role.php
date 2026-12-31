<?php

namespace Modules\PkgAutorisation\Models;

use App\Traits\BaseModelTrait;
use App\Traits\HasDynamicContext;
use App\Traits\HasReference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Core\App\Traits\HasDynamicAttributes;
use Modules\Core\Models\MenuItem;
use Modules\PkgWidgets\Models\Widget;
use Spatie\Permission\Models\Role as SpatieRole;
use Spatie\Permission\PermissionRegistrar;

class Role extends SpatieRole
{
    use HasFactory, HasReference, HasDynamicContext, BaseModelTrait, HasDynamicAttributes;

    public const RESPONSABLE_FORMATION_ROLE = 'responsable-formation';
    public const COORDINATEUR_PEDAGOGIQUE_ROLE = 'coordinateur-pedagogique';
    public const ADMIN_FORMATEUR_ROLE = self::COORDINATEUR_PEDAGOGIQUE_ROLE;
    public const FORMATEUR_ROLE = 'formateur';
    public const EVALUATEUR_ROLE = 'evaluateur';
    public const SURVEILLANT_GENERAL_ROLE = 'surveillant-general';
    public const GAPP_ROLE = 'gapp';
    public const APPRENANT_ROLE = 'apprenant';
    public const CHERCHEUR_ROLE = 'chercheur';

    /**
     * Les attributs remplissables pour le modèle.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'guard_name',
        'reference',
    ];

    public $manyToMany = [
        'Permission' => ['relation' => 'permissions', 'foreign_key' => 'permission_id'],
        'Widget' => ['relation' => 'widgets', 'foreign_key' => 'widget_id'],
        'User' => ['relation' => 'users', 'foreign_key' => 'user_id'],
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->isOwnedByUser = false;
    }

    public function widgets(): BelongsToMany
    {
        return $this->belongsToMany(Widget::class, 'role_widget');
    }

    public function users(): BelongsToMany
    {
        return $this->morphedByMany(
            User::class,
            'model',
            config('permission.table_names.model_has_roles', 'model_has_roles'),
            app(PermissionRegistrar::class)->pivotRole,
            config('permission.column_names.model_morph_key', 'model_id')
        );
    }

    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'role_id', 'id');
    }

    public function __toString(): string
    {
        return (string) ($this->name ?? '');
    }

    public function generateReference(): string
    {
        return (string) ($this->name ?? '');
    }
}
