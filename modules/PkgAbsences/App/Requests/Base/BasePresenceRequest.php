<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgAbsences\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgAbsences\Models\Presence;

class BasePresenceRequest extends FormRequest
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
            'seance_formation_id' => 'required',
            'apprenant_id' => 'required',
            'confirme_apprenant_at' => 'nullable',
            'est_present' => 'nullable|boolean',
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
            'seance_formation_id.required' => __('validation.required', ['attribute' => __('PkgAbsences::Presence.seance_formation_id')]),
            'apprenant_id.required' => __('validation.required', ['attribute' => __('PkgAbsences::Presence.apprenant_id')]),
            'confirme_apprenant_at.required' => __('validation.required', ['attribute' => __('PkgAbsences::Presence.confirme_apprenant_at')]),
            'est_present.required' => __('validation.required', ['attribute' => __('PkgAbsences::Presence.est_present')]),
            'remarque.required' => __('validation.required', ['attribute' => __('PkgAbsences::Presence.remarque')])
        ];
    }

}
