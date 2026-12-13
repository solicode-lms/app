<?php
// Gapp v3



namespace Modules\PkgWidgets\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgWidgets\Models\Widget;

class BaseWidgetRequest extends FormRequest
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
            'icon' => 'nullable|string|max:255',
            'name' => 'required|string|max:255',
            'label' => 'nullable|string|max:255',
            'definition_metier' => 'nullable|string',
            'type' => 'required|string|max:255',
            'formule_label' => 'nullable|string|max:255',
            'section' => 'nullable|string|max:255',
            'is_default_visible' => 'required|boolean',
            'color' => 'nullable|string|max:255',
            'is_active' => 'required|boolean',
            'sys_color_id' => 'nullable',
            'roles' => 'nullable|array'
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
            'ordre.required' => __('validation.required', ['attribute' => __('PkgWidgets::widget.ordre')]),
            'icon.required' => __('validation.required', ['attribute' => __('PkgWidgets::widget.icon')]),
            'icon.max' => __('validation.iconMax'),
            'name.required' => __('validation.required', ['attribute' => __('PkgWidgets::widget.name')]),
            'name.max' => __('validation.nameMax'),
            'label.required' => __('validation.required', ['attribute' => __('PkgWidgets::widget.label')]),
            'label.max' => __('validation.labelMax'),
            'definition_metier.required' => __('validation.required', ['attribute' => __('PkgWidgets::widget.definition_metier')]),
            'type.required' => __('validation.required', ['attribute' => __('PkgWidgets::widget.type')]),
            'type.max' => __('validation.typeMax'),
            'formule_label.required' => __('validation.required', ['attribute' => __('PkgWidgets::widget.formule_label')]),
            'formule_label.max' => __('validation.formule_labelMax'),
            'section.required' => __('validation.required', ['attribute' => __('PkgWidgets::widget.section')]),
            'section.max' => __('validation.sectionMax'),
            'is_default_visible.required' => __('validation.required', ['attribute' => __('PkgWidgets::widget.is_default_visible')]),
            'color.required' => __('validation.required', ['attribute' => __('PkgWidgets::widget.color')]),
            'color.max' => __('validation.colorMax'),
            'is_active.required' => __('validation.required', ['attribute' => __('PkgWidgets::widget.is_active')]),
            'sys_color_id.required' => __('validation.required', ['attribute' => __('PkgWidgets::widget.sys_color_id')]),
            'roles.required' => __('validation.required', ['attribute' => __('PkgAutorisation::role.plural')]),
            'roles.array' => __('validation.array', ['attribute' => __('PkgAutorisation::role.plural')])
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
            'roles' => $this->has('roles') ? $this->roles : []
        ]);
    }
}
