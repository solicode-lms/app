<?php
// Gapp v3



namespace Modules\PkgConsolePilotage\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BaseConsoleValidationFileRequest extends FormRequest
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
            'priorite' => 'nullable|integer',
            'pairs_eligibles_count' => 'nullable|integer',
            'is_over_48h' => 'nullable|boolean',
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
            'apprenant_nom.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleValidationFile.apprenant_nom')]),
            'apprenant_nom.max' => __('validation.apprenant_nomMax'),
            'tache_titre.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleValidationFile.tache_titre')]),
            'tache_titre.max' => __('validation.tache_titreMax'),
            'priorite.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleValidationFile.priorite')]),
            'pairs_eligibles_count.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleValidationFile.pairs_eligibles_count')]),
            'is_over_48h.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleValidationFile.is_over_48h')]),
            'priority_score.required' => __('validation.required', ['attribute' => __('PkgConsolePilotage::consoleValidationFile.priority_score')])
        ];
    }

}
