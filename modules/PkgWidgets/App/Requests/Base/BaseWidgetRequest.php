<?php
// Gapp v3

namespace Modules\PkgWidgets\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\PkgWidgets\Enums\WidgetSectionEnum;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;

/**
 * FormRequest de base généré par Gapp pour l'entité Widget.
 *
 * @gapp-version V3
 */
class BaseWidgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ordre' => 'nullable|integer',
            'icon' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'label' => 'nullable|string|max:255',
            'type' => ['required', 'string', Rule::in(array_map(static fn ($c) => $c->value, WidgetTypeEnum::cases()))],
            'section' => ['nullable', 'string', Rule::in(array_map(static fn ($c) => $c->value, WidgetSectionEnum::cases()))],
            'is_default_visible' => 'nullable|boolean',
            'model_id' => 'nullable|integer',
            'color' => 'nullable|string|max:255',
            'sys_color_id' => 'nullable|integer',
            'roles' => 'nullable|array',
            'reference' => 'nullable|string|max:255',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'roles' => $this->input('roles', []),
            'is_default_visible' => $this->boolean('is_default_visible', true),
        ]);
    }
}
