<?php

namespace Modules\Core\App\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('menuItem') ?? $this->route('id');

        return [
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'parent_id' => ['nullable', 'integer', 'exists:menu_items,id'],
            'sys_module_id' => ['nullable', 'integer', 'exists:sys_modules,id'],
            'label' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:120'],
            'route_name' => ['nullable', 'string', 'max:255'],
            'route_params' => ['nullable', 'array'],
            'url_pattern' => ['nullable', 'string', 'max:255'],
            'permission_name' => ['nullable', 'string', 'max:255'],
            'ordre' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_custom' => ['nullable', 'boolean'],
            'reference' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('menu_items', 'reference')->ignore($id),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $routeParams = $this->input('route_params');
        if (is_string($routeParams)) {
            $trimmed = trim($routeParams);
            $routeParams = $trimmed === '' ? null : json_decode($trimmed, true);
        }

        $this->merge([
            'parent_id' => $this->input('parent_id') !== '' ? $this->input('parent_id') : null,
            'sys_module_id' => $this->input('sys_module_id') !== '' ? $this->input('sys_module_id') : null,
            'route_params' => is_array($routeParams) ? $routeParams : null,
            'icon' => $this->filled('icon') ? $this->input('icon') : 'fas fa-circle',
            'ordre' => $this->filled('ordre') ? (int) $this->input('ordre') : 100,
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : true,
            'is_custom' => $this->has('is_custom') ? $this->boolean('is_custom') : true,
        ]);
    }
}
