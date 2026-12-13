<?php

namespace Modules\PkgWidgets\App\Requests;

use Illuminate\Validation\Rule;
use Modules\PkgWidgets\App\Requests\Base\BaseWidgetRequest;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;

class WidgetRequest extends BaseWidgetRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'type' => ['required', 'string', Rule::in(array_map(static fn ($c) => $c->value, WidgetTypeEnum::cases()))],
            'section' => ['nullable', 'string', Rule::in(array_map(static fn ($c) => $c->value, WidgetSectionEnum::cases()))],
            'model_id' => 'nullable|integer',
            'definition_metier' => 'nullable|string',
            'formule_label' => 'nullable|string|max:255',
            'is_default_visible' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'sys_color_id' => 'nullable|integer',
            'reference' => 'nullable|string|max:255',
        ]);
    }

    protected function prepareForValidation()
    {
        parent::prepareForValidation();

        $this->merge([
            'is_default_visible' => $this->boolean('is_default_visible', true),
            'is_active' => $this->boolean('is_active', false),
        ]);
    }
}
