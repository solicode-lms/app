<?php

namespace Modules\PkgAutorisation\Models;

use App\Traits\BaseModelTrait;
use App\Traits\HasDynamicContext;
use App\Traits\HasReference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Core\App\Traits\HasDynamicAttributes;
use Modules\Core\Models\Feature;
use Modules\Core\Models\SysController;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    use HasFactory, HasReference, HasDynamicContext, BaseModelTrait, HasDynamicAttributes;

    /**
     * Les attributs remplissables pour le modèle.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'guard_name',
        'controller_id',
        'reference',
    ];

    public $manyToMany = [
        'Feature' => ['relation' => 'features', 'foreign_key' => 'feature_id'],
        'Role' => ['relation' => 'roles', 'foreign_key' => 'role_id'],
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->isOwnedByUser = false;
        $this->manyToOne = [
            'controller' => [
                'model' => "Modules\\Core\\Models\\SysController",
                'relation' => 'controller',
                'foreign_key' => 'controller_id',
            ],
        ];
    }

    public function sysController(): BelongsTo
    {
        return $this->belongsTo(SysController::class, 'controller_id', 'id');
    }

    public function controller(): BelongsTo
    {
        return $this->sysController();
    }

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(Feature::class, 'feature_permission');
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
