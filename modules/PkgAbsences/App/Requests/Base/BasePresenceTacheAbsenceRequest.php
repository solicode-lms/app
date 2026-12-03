<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgAbsences\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgAbsences\Models\PresenceTacheAbsence;

class BasePresenceTacheAbsenceRequest extends FormRequest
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
            'presence_id' => 'required',
            'realisation_tache_id' => 'required',
            'ancien_etat_realisation_tache_id' => 'required'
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
            'presence_id.required' => __('validation.required', ['attribute' => __('PkgAbsences::PresenceTacheAbsence.presence_id')]),
            'realisation_tache_id.required' => __('validation.required', ['attribute' => __('PkgAbsences::PresenceTacheAbsence.realisation_tache_id')]),
            'ancien_etat_realisation_tache_id.required' => __('validation.required', ['attribute' => __('PkgAbsences::PresenceTacheAbsence.ancien_etat_realisation_tache_id')])
        ];
    }

}
