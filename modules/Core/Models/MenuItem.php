<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Modules\Core\Models\Base\BaseMenuItem;

class MenuItem extends BaseMenuItem
{
    protected $table = 'menu_items';

    protected $casts = [
        'route_params' => 'array',
        'is_active' => 'boolean',
        'is_custom' => 'boolean',
        'ordre' => 'integer',
    ];

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('ordre')
            ->orderBy('id');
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
}
