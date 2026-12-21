<?php


namespace Modules\PkgWidgets\Models;

use Illuminate\Support\Str;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Base\BaseWidget;
use Modules\PkgWidgets\Widgets\AbstractWidget;
use Modules\PkgWidgets\Widgets\WidgetRegistry;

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

    public function getSlugAttribute(): string
    {
        $reference = trim((string) ($this->reference ?? ''));
        if ($reference !== '') {
            $handler = WidgetRegistry::find($reference);
            if ($handler) {
                return $handler->defaultSlug();
            }

            return AbstractWidget::resolveSlugFromKey($reference);
        }

        $name = trim((string) ($this->name ?? 'widget'));

        return Str::slug($name) ?: 'widget';
    }
   
}
