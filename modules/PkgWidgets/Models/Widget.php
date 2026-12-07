<?php


namespace Modules\PkgWidgets\Models;

use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Base\BaseWidget;

class Widget extends BaseWidget
{
    protected $with = [
        'sysColor',
    ];

    protected $casts = [
        'type' => WidgetTypeEnum::class,
        'section' => WidgetSectionEnum::class,
        'is_default_visible' => 'boolean',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        // Suppression de l'attribut dynamique `package` lié à l'ancienne colonne `model_id`
        unset($this->dynamicAttributes['package']);
    }

    public function getFillable(): array
    {
        return array_values(array_unique(array_merge(
            parent::getFillable(),
            ['definition_metier', 'formule_label']
        )));
    }

    public function __toString()
    {
        return ($this->label ?? ($this->name ?? ""));
    }

    
    public function generateReference(): string
    {
        return $this->name ;
    }
   
}
