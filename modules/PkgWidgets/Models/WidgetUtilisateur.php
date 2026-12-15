<?php

namespace Modules\PkgWidgets\Models;

use Modules\PkgWidgets\Models\Base\BaseWidgetUtilisateur;

class WidgetUtilisateur extends BaseWidgetUtilisateur
{
    protected $with = [
        'user',
    ];

    protected $casts = [
        'visible' => 'boolean',
        'is_expanded' => 'boolean',
        'ordre' => 'integer',
        'parametres' => 'array',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        foreach (['is_expanded', 'parametres'] as $col) {
            if (!in_array($col, $this->fillable, true)) {
                $this->fillable[] = $col;
            }
        }
        $this->isOwnedByUser = true;
        $this->ownerRelationPath = 'user';
    }

    public function getParametre(string $key, mixed $default = null): mixed
    {
        $params = is_array($this->parametres) ? $this->parametres : [];
        return array_key_exists($key, $params) ? $params[$key] : $default;
    }

    public function __toString()
    {
        return $this->titre ?? ($this->widget?->name ?? '');
    }

    public function generateReference(): string
    {
        return $this->user->reference . '-' . $this->widget->reference;
    }
}
