<?php
// Gapp v3



namespace Modules\PkgAutorisation\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgAutorisation\Models\Role;

class BaseRoleRequest extends FormRequest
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
            'name' => 'required|string|max:255',
            'guard_name' => 'required|string|max:255',
            'permissions' => 'nullable|array',
            'widgets' => 'nullable|array',
            'users' => 'nullable|array'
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
            'name.required' => __('validation.required', ['attribute' => __('PkgAutorisation::role.name')]),
            'name.max' => __('validation.nameMax'),
            'guard_name.required' => __('validation.required', ['attribute' => __('PkgAutorisation::role.guard_name')]),
            'guard_name.max' => __('validation.guard_nameMax'),
            'permissions.required' => __('validation.required', ['attribute' => __('PkgAutorisation::permission.plural')]),
            'permissions.array' => __('validation.array', ['attribute' => __('PkgAutorisation::permission.plural')]),
            'widgets.required' => __('validation.required', ['attribute' => __('PkgWidgets::widget.plural')]),
            'widgets.array' => __('validation.array', ['attribute' => __('PkgWidgets::widget.plural')]),
            'users.required' => __('validation.required', ['attribute' => __('PkgAutorisation::user.plural')]),
            'users.array' => __('validation.array', ['attribute' => __('PkgAutorisation::user.plural')])
        ];
    }

    /**
     * Prépare et sanitize les données avant la validation.
     *
     * - Pour les relations ManyToMany, on s'assure que le champ est toujours un tableau (vide si non fourni).
     * - Pour les champs éditables par rôles, on délègue au service la sanitation en fonction de l'utilisateur.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        $this->merge([
            'permissions' => $this->has('permissions') ? $this->permissions : [],
            'widgets' => $this->has('widgets') ? $this->widgets : [],
            'users' => $this->has('users') ? $this->users : []
        ]);
    }
}
