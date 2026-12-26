<?php
// Gapp v3



namespace Modules\PkgCreationTache\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgCreationTache\Models\PhaseProjet;

class BasePhaseProjetRequest extends FormRequest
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
            'ordre' => 'required|integer',
            'nom' => 'required|string|max:255',
            'description' => 'required|string',
            'code' => 'required|string|max:255'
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
            'ordre.required' => __('validation.required', ['attribute' => __('PkgCreationTache::phaseProjet.ordre')]),
            'nom.required' => __('validation.required', ['attribute' => __('PkgCreationTache::phaseProjet.nom')]),
            'nom.max' => __('validation.nomMax'),
            'description.required' => __('validation.required', ['attribute' => __('PkgCreationTache::phaseProjet.description')]),
            'code.required' => __('validation.required', ['attribute' => __('PkgCreationTache::phaseProjet.code')]),
            'code.max' => __('validation.codeMax')
        ];
    }

}
