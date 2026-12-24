<?php
// Gapp v3



namespace Modules\Core\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Models\MenuItem;

class BaseMenuItemRequest extends FormRequest
{
    /**
     * Détermine si l'utilisateur est autorisé à effectuer cette requête.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Retourne les règles de validation appliquées aux champs de la requête.
     *
     * @return array
     */
    public function rules(): array
    {
        return [
            'ordre' => 'nullable|integer',
            'role_id' => 'required',
            'label' => 'required|string|max:255',
            'parent_id' => 'nullable',
            'icon' => 'nullable|string|max:255',
            'route_name' => 'nullable|string|max:255',
            'permission_name' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'sys_module_id' => 'nullable',
            'url_pattern' => 'nullable|string|max:255',
            'route_params' => 'nullable',
            'is_custom' => 'nullable|boolean'
        ];
    }

    /**
     * Retourne les messages de validation associés aux règles.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'ordre.required' => __('validation.required', ['attribute' => __('Core::menuItem.ordre')]),
            'role_id.required' => __('validation.required', ['attribute' => __('Core::menuItem.role_id')]),
            'label.required' => __('validation.required', ['attribute' => __('Core::menuItem.label')]),
            'label.max' => __('validation.labelMax'),
            'parent_id.required' => __('validation.required', ['attribute' => __('Core::menuItem.parent_id')]),
            'icon.required' => __('validation.required', ['attribute' => __('Core::menuItem.icon')]),
            'icon.max' => __('validation.iconMax'),
            'route_name.required' => __('validation.required', ['attribute' => __('Core::menuItem.route_name')]),
            'route_name.max' => __('validation.route_nameMax'),
            'permission_name.required' => __('validation.required', ['attribute' => __('Core::menuItem.permission_name')]),
            'permission_name.max' => __('validation.permission_nameMax'),
            'is_active.required' => __('validation.required', ['attribute' => __('Core::menuItem.is_active')]),
            'sys_module_id.required' => __('validation.required', ['attribute' => __('Core::menuItem.sys_module_id')]),
            'url_pattern.required' => __('validation.required', ['attribute' => __('Core::menuItem.url_pattern')]),
            'url_pattern.max' => __('validation.url_patternMax'),
            'route_params.required' => __('validation.required', ['attribute' => __('Core::menuItem.route_params')]),
            'is_custom.required' => __('validation.required', ['attribute' => __('Core::menuItem.is_custom')])
        ];
    }

}
