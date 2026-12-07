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
        'ordre' => 'integer',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->isOwnedByUser = true;
        $this->ownerRelationPath = 'user';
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
