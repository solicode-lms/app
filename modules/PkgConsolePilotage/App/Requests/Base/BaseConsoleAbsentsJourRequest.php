<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BaseConsoleAbsentsJourRequest extends FormRequest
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
            'code_seance' => 'nullable|string|max:255',
            'groupe_nom' => 'nullable|string|max:255',
            'est_cloturee' => 'nullable|boolean',
            'absents_count' => 'nullable|integer',
            'non_valides_count' => 'nullable|integer',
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
            'code_seance.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleAbsentsJour.code_seance')]),
            'code_seance.max' => __('validation.code_seanceMax'),
            'groupe_nom.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleAbsentsJour.groupe_nom')]),
            'groupe_nom.max' => __('validation.groupe_nomMax'),
            'est_cloturee.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleAbsentsJour.est_cloturee')]),
            'absents_count.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleAbsentsJour.absents_count')]),
            'non_valides_count.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleAbsentsJour.non_valides_count')]),
            'priority_score.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleAbsentsJour.priority_score')])
        ];
    }

}
