<?php

namespace Modules\PkgAutorisation\App\Requests;

use Modules\PkgAutorisation\App\Requests\Base\BaseRoleRequest;

class RoleRequest extends BaseRoleRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'users' => 'nullable|array',
            'users.*' => 'integer|exists:users,id',
            'features' => 'nullable|array',
            'features.*' => 'integer|exists:features,id',
        ]);
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'features.array' => __('validation.array', ['attribute' => __('Core::feature.plural')]),
        ]);
    }

    /**
     * En V3 JSON, n'injecte pas de tableaux vides pour les relations absentes
     * afin de préserver les permissions, widgets et utilisateurs non transmis.
     */
    protected function prepareForValidation(): void
    {
        // Intentionnellement vide : seules les clés envoyées sont synchronisées.
    }
}
