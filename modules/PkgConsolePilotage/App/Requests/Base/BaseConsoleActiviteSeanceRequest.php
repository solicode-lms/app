<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BaseConsoleActiviteSeanceRequest extends FormRequest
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
            'parcours_code' => 'nullable|string|max:255',
            'tache_titre' => 'nullable|string|max:255',
            'statut_code' => 'nullable|string|max:255',
            'priority_score' => 'nullable|integer',
            'is_urgent' => 'nullable|boolean'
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
            'apprenant_nom.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleActiviteSeance.apprenant_nom')]),
            'apprenant_nom.max' => __('validation.apprenant_nomMax'),
            'parcours_code.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleActiviteSeance.parcours_code')]),
            'parcours_code.max' => __('validation.parcours_codeMax'),
            'tache_titre.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleActiviteSeance.tache_titre')]),
            'tache_titre.max' => __('validation.tache_titreMax'),
            'statut_code.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleActiviteSeance.statut_code')]),
            'statut_code.max' => __('validation.statut_codeMax'),
            'priority_score.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleActiviteSeance.priority_score')]),
            'is_urgent.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleActiviteSeance.is_urgent')])
        ];
    }

}
