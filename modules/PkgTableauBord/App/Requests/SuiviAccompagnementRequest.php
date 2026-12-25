<?php

namespace Modules\PkgTableauBord\App\Requests;

use Illuminate\Validation\Rule;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgTableauBord\App\Requests\Base\BaseSuiviAccompagnementRequest;
use Modules\PkgTableauBord\Models\SuiviAccompagnement;

class SuiviAccompagnementRequest extends BaseSuiviAccompagnementRequest
{
    /**
     * Retourne les règles métier de validation pour SuiviAccompagnement.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();
        $isFormateur = $user && method_exists($user, 'hasRole') && $user->hasRole(Role::FORMATEUR_ROLE);

        return [
            'realisation_tache_id' => ['required', 'integer', 'exists:realisation_taches,id'],
            'type_remediation' => ['required', 'string', 'max:50', Rule::in(SuiviAccompagnement::getTypesValides())],
            'formateur_id' => $isFormateur
                ? ['nullable', 'integer', 'exists:formateurs,id']
                : ['required', 'integer', 'exists:formateurs,id'],
            'est_traite' => ['required', 'boolean'],
            'diagnostic' => ['nullable', 'string'],
            'traite_le' => ['nullable', 'date'],
            'constat_accompagnement' => ['nullable', 'string'],
            'est_resolu' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Retourne les messages de validation personnalisés.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'type_remediation.in' => __('Le type d\'accompagnement sélectionné est invalide.'),
        ]);
    }
}
