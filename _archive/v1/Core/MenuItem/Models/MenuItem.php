<?php

namespace Modules\Core\Models;

use App\Traits\HasDynamicContext;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;

class MenuItem extends BaseModel
{
    use HasFactory, HasDynamicContext;

    protected $table = 'menu_items';

    protected $fillable = [
        'role_id',
        'parent_id',
        'sys_module_id',
        'label',
        'icon',
        'route_name',
        'route_params',
        'url_pattern',
        'permission_name',
        'ordre',
        'is_active',
        'is_custom',
        'reference',
    ];

    protected $casts = [
        'route_params' => 'array',
        'is_active' => 'boolean',
        'is_custom' => 'boolean',
        'ordre' => 'integer',
    ];

    public $manyToOne = [
        'role' => [
            'model' => Role::class,
            'relation' => 'role',
            'foreign_key' => 'role_id',
        ],
        'parent' => [
            'model' => self::class,
            'relation' => 'parent',
            'foreign_key' => 'parent_id',
        ],
        'sysModule' => [
            'model' => SysModule::class,
            'relation' => 'sysModule',
            'foreign_key' => 'sys_module_id',
        ],
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('ordre')
            ->orderBy('id');
    }

    public function sysModule(): BelongsTo
    {
        return $this->belongsTo(SysModule::class, 'sys_module_id');
    }

    public function generateReference(): string
    {
        if (!empty($this->reference)) {
            return (string) $this->reference;
        }

        $roleSlug = Str::slug((string) ($this->role_id ?? '0'));
        $target = Str::slug((string) ($this->route_name ?: $this->label ?: 'item'));

        return 'menu-' . $roleSlug . '-' . $target . '-' . Str::lower(Str::random(6));
    }

    public function __toString(): string
    {
        return (string) ($this->label ?? '');
    }
}
