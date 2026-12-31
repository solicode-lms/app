<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BaseConsoleEncadrementTutoRequest extends FormRequest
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
            'etat_code' => 'nullable|string|max:255',
            'tache_titre' => 'nullable|string|max:255',
            'date_debut_label' => 'nullable|string|max:255',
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
            'apprenant_nom.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleEncadrementTuto.apprenant_nom')]),
            'apprenant_nom.max' => __('validation.apprenant_nomMax'),
            'etat_code.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleEncadrementTuto.etat_code')]),
            'etat_code.max' => __('validation.etat_codeMax'),
            'tache_titre.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleEncadrementTuto.tache_titre')]),
            'tache_titre.max' => __('validation.tache_titreMax'),
            'date_debut_label.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleEncadrementTuto.date_debut_label')]),
            'date_debut_label.max' => __('validation.date_debut_labelMax'),
            'priority_score.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleEncadrementTuto.priority_score')])
        ];
    }

}
