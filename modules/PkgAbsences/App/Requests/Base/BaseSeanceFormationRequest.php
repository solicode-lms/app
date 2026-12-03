<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgAbsences\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgAbsences\Models\SeanceFormation;

class BaseSeanceFormationRequest extends FormRequest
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
            'seance_planning_id' => 'required',
            'date_seance' => 'required',
            'remarque' => 'nullable|string',
            'est_cloturee' => 'required|boolean',
            'forcer_confirmation_apprenant' => 'required|boolean',
            'est_creee_automatiquement' => 'nullable|boolean'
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
            'seance_planning_id.required' => __('validation.required', ['attribute' => __('PkgAbsences::SeanceFormation.seance_planning_id')]),
            'date_seance.required' => __('validation.required', ['attribute' => __('PkgAbsences::SeanceFormation.date_seance')]),
            'remarque.required' => __('validation.required', ['attribute' => __('PkgAbsences::SeanceFormation.remarque')]),
            'est_cloturee.required' => __('validation.required', ['attribute' => __('PkgAbsences::SeanceFormation.est_cloturee')]),
            'forcer_confirmation_apprenant.required' => __('validation.required', ['attribute' => __('PkgAbsences::SeanceFormation.forcer_confirmation_apprenant')]),
            'est_creee_automatiquement.required' => __('validation.required', ['attribute' => __('PkgAbsences::SeanceFormation.est_creee_automatiquement')])
        ];
    }

}
