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

    public function __toString()
    {
        return ($this->label ?? ($this->name ?? ""));
    }

    
    public function generateReference(): string
    {
        return $this->name ;
    }
   
}
