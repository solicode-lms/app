<?php
// Gapp v3



namespace Modules\PkgCompetences\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgCompetences\Models\Chapitre;

class BaseChapitreRequest extends FormRequest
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
            'nom' => 'required|string|max:255',
            'unite_apprentissage_id' => 'required',
            'duree_en_heure' => 'required',
            'isOfficiel' => 'nullable|boolean',
            'lien' => 'required|string|max:255|url',
            'description' => 'nullable|string',
            'etape' => 'nullable|integer',
            'type_chapitre' => 'required|string|max:255',
            'formateur_id' => 'nullable',
            'is_imitation_ua' => 'nullable|boolean'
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
            'ordre.required' => __('validation.required', ['attribute' => __('PkgCompetences::chapitre.ordre')]),
            'code.required' => __('validation.required', ['attribute' => __('PkgCompetences::chapitre.code')]),
            'code.max' => __('validation.codeMax'),
            'nom.required' => __('validation.required', ['attribute' => __('PkgCompetences::chapitre.nom')]),
            'nom.max' => __('validation.nomMax'),
            'unite_apprentissage_id.required' => __('validation.required', ['attribute' => __('PkgCompetences::chapitre.unite_apprentissage_id')]),
            'duree_en_heure.required' => __('validation.required', ['attribute' => __('PkgCompetences::chapitre.duree_en_heure')]),
            'isOfficiel.required' => __('validation.required', ['attribute' => __('PkgCompetences::chapitre.isOfficiel')]),
            'lien.required' => __('validation.required', ['attribute' => __('PkgCompetences::chapitre.lien')]),
            'lien.max' => __('validation.lienMax'),
            'description.required' => __('validation.required', ['attribute' => __('PkgCompetences::chapitre.description')]),
            'etape.required' => __('validation.required', ['attribute' => __('PkgCompetences::chapitre.etape')]),
            'type_chapitre.required' => __('validation.required', ['attribute' => __('PkgCompetences::chapitre.type_chapitre')]),
            'type_chapitre.max' => __('validation.type_chapitreMax'),
            'formateur_id.required' => __('validation.required', ['attribute' => __('PkgCompetences::chapitre.formateur_id')]),
            'is_imitation_ua.required' => __('validation.required', ['attribute' => __('PkgCompetences::chapitre.is_imitation_ua')])
        ];
    }

}
