<?php
// Gapp v3



namespace Modules\PkgAbsences\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgAbsences\Models\SeancePlanning;

class BaseSeancePlanningRequest extends FormRequest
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
            'emploi_temps_id' => 'required',
            'groupe_id' => 'required',
            'jour_semaine' => 'required|boolean',
            'code_seance' => 'required|string|max:255',
            'est_confirmee' => 'required|boolean',
            'remarque' => 'nullable|string'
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
            'emploi_temps_id.required' => __('validation.required', ['attribute' => __('PkgAbsences::seancePlanning.emploi_temps_id')]),
            'groupe_id.required' => __('validation.required', ['attribute' => __('PkgAbsences::seancePlanning.groupe_id')]),
            'jour_semaine.required' => __('validation.required', ['attribute' => __('PkgAbsences::seancePlanning.jour_semaine')]),
            'code_seance.required' => __('validation.required', ['attribute' => __('PkgAbsences::seancePlanning.code_seance')]),
            'code_seance.max' => __('validation.code_seanceMax'),
            'est_confirmee.required' => __('validation.required', ['attribute' => __('PkgAbsences::seancePlanning.est_confirmee')]),
            'remarque.required' => __('validation.required', ['attribute' => __('PkgAbsences::seancePlanning.remarque')])
        ];
    }

}
