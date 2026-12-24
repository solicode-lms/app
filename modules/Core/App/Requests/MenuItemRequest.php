<?php

namespace Modules\Core\App\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Core\Models\MenuItem;

class MenuItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $routeParam = $this->route('menuItem') ?? $this->route('id');
        $id = $routeParam instanceof MenuItem
            ? $routeParam->getKey()
            : ($routeParam !== null ? (int) $routeParam : null);

        $isCreate = $this->isMethod('POST');
        $existingItem = (!$isCreate && $id) ? MenuItem::query()->find($id) : null;
        $effectiveRoleId = $this->exists('role_id')
            ? $this->input('role_id')
            : $existingItem?->role_id;

        $parentRules = [
            'nullable',
            'integer',
            'exists:menu_items,id',
        ];
        if ($id) {
            $parentRules[] = Rule::notIn([(int) $id, (string) $id]);
        }
        $parentRules[] = function (string $attribute, mixed $value, \Closure $fail) use ($effectiveRoleId): void {
            if ($value === null || $value === '') {
                return;
            }

            $parent = MenuItem::query()->find((int) $value);
            if (!$parent) {
                return;
            }

            if ($effectiveRoleId !== null && $effectiveRoleId !== '' && (int) $parent->role_id !== (int) $effectiveRoleId) {
                $fail(__('Le menu parent doit appartenir au même rôle.'));
                return;
            }

            if ($parent->parent_id !== null) {
                $fail(__('Le menu parent doit être une entrée racine (sans parent).'));
            }
        };

        return [
            'role_id' => [$isCreate || $this->exists('role_id') ? 'required' : 'sometimes', 'integer', 'exists:roles,id'],
            'parent_id' => $parentRules,
            'sys_module_id' => ['nullable', 'integer', 'exists:sys_modules,id'],
            'label' => [$isCreate || $this->exists('label') ? 'required' : 'sometimes', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:120'],
            'route_name' => ['nullable', 'string', 'max:255'],
            'route_params' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === null) {
                        return;
                    }
                    if (!is_array($value)) {
                        $fail(__('Les paramètres de route doivent être un objet JSON valide.'));
                        return;
                    }
                    if ($value !== [] && array_is_list($value)) {
                        $fail(__('Les paramètres de route doivent être un tableau associatif JSON (clé/valeur).'));
                    }
                },
            ],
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
        $isCreate = $this->isMethod('POST');
        $merge = [];

        if ($this->exists('parent_id')) {
            $merge['parent_id'] = $this->input('parent_id') !== '' ? $this->input('parent_id') : null;
        }

        if ($this->exists('sys_module_id')) {
            $merge['sys_module_id'] = $this->input('sys_module_id') !== '' ? $this->input('sys_module_id') : null;
        }

        if ($this->exists('route_params')) {
            $routeParams = $this->input('route_params');
            if (is_string($routeParams)) {
                $trimmed = trim($routeParams);
                if ($trimmed === '') {
                    $merge['route_params'] = null;
                } else {
                    $decoded = json_decode($trimmed, true);
                    $merge['route_params'] = (json_last_error() === JSON_ERROR_NONE && is_array($decoded))
                        ? $decoded
                        : $trimmed;
                }
            }
        }

        if ($isCreate || $this->exists('icon')) {
            $merge['icon'] = $this->filled('icon') ? $this->input('icon') : 'fas fa-circle';
        }

        if ($isCreate || $this->exists('ordre')) {
            $merge['ordre'] = $this->filled('ordre') ? (int) $this->input('ordre') : 100;
        }

        if ($isCreate || $this->has('is_active')) {
            $merge['is_active'] = $this->has('is_active') ? $this->boolean('is_active') : true;
        }

        if ($isCreate || $this->has('is_custom')) {
            $merge['is_custom'] = $this->has('is_custom') ? $this->boolean('is_custom') : true;
        }

        if (!empty($merge)) {
            $this->merge($merge);
        }
    }
}
