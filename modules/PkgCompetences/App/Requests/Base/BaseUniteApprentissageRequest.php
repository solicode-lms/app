<?php
// Gapp v3



namespace Modules\PkgCompetences\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgCompetences\Models\UniteApprentissage;

class BaseUniteApprentissageRequest extends FormRequest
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
            'code' => 'nullable|string|max:255',
            'type_ua' => 'required|string|max:255',
            'nom' => 'required|string|max:255',
            'micro_competence_id' => 'required',
            'lien' => 'nullable|string|max:255|url',
            'description' => 'nullable|string'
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
            'ordre.required' => __('validation.required', ['attribute' => __('PkgCompetences::uniteApprentissage.ordre')]),
            'code.required' => __('validation.required', ['attribute' => __('PkgCompetences::uniteApprentissage.code')]),
            'code.max' => __('validation.codeMax'),
            'type_ua.required' => __('validation.required', ['attribute' => __('PkgCompetences::uniteApprentissage.type_ua')]),
            'type_ua.max' => __('validation.type_uaMax'),
            'nom.required' => __('validation.required', ['attribute' => __('PkgCompetences::uniteApprentissage.nom')]),
            'nom.max' => __('validation.nomMax'),
            'micro_competence_id.required' => __('validation.required', ['attribute' => __('PkgCompetences::uniteApprentissage.micro_competence_id')]),
            'lien.required' => __('validation.required', ['attribute' => __('PkgCompetences::uniteApprentissage.lien')]),
            'lien.max' => __('validation.lienMax'),
            'description.required' => __('validation.required', ['attribute' => __('PkgCompetences::uniteApprentissage.description')])
        ];
    }

}
