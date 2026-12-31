<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BaseConsoleBesoinAideRequest extends FormRequest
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
            'apprenant_nom' => 'nullable|string|max:255',
            'tache_titre' => 'nullable|string|max:255',
            'source' => 'nullable|string|max:255',
            'etat_code' => 'nullable|string|max:255',
            'priority_score' => 'nullable|integer'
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
            'apprenant_nom.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleBesoinAide.apprenant_nom')]),
            'apprenant_nom.max' => __('validation.apprenant_nomMax'),
            'tache_titre.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleBesoinAide.tache_titre')]),
            'tache_titre.max' => __('validation.tache_titreMax'),
            'source.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleBesoinAide.source')]),
            'source.max' => __('validation.sourceMax'),
            'etat_code.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleBesoinAide.etat_code')]),
            'etat_code.max' => __('validation.etat_codeMax'),
            'priority_score.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleBesoinAide.priority_score')])
        ];
    }

}
