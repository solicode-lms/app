<?php
// Ce fichier est maintenu par ESSARRAJ Fouad



namespace Modules\PkgAbsences\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgAbsences\Models\EmploiTemp;

class BaseEmploiTempRequest extends FormRequest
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
            'titre' => 'required|string|max:255',
            'date_debut' => 'required',
            'date_fin' => 'required',
            'formateur_id' => 'required',
            'annee_formation_id' => 'nullable',
            'remarque' => 'nullable|string',
            'est_actif' => 'nullable|boolean',
            'gestion_automatique_absence' => 'nullable|boolean'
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
            'titre.required' => __('validation.required', ['attribute' => __('PkgAbsences::EmploiTemp.titre')]),
            'titre.max' => __('validation.titreMax'),
            'date_debut.required' => __('validation.required', ['attribute' => __('PkgAbsences::EmploiTemp.date_debut')]),
            'date_fin.required' => __('validation.required', ['attribute' => __('PkgAbsences::EmploiTemp.date_fin')]),
            'formateur_id.required' => __('validation.required', ['attribute' => __('PkgAbsences::EmploiTemp.formateur_id')]),
            'annee_formation_id.required' => __('validation.required', ['attribute' => __('PkgAbsences::EmploiTemp.annee_formation_id')]),
            'remarque.required' => __('validation.required', ['attribute' => __('PkgAbsences::EmploiTemp.remarque')]),
            'est_actif.required' => __('validation.required', ['attribute' => __('PkgAbsences::EmploiTemp.est_actif')]),
            'gestion_automatique_absence.required' => __('validation.required', ['attribute' => __('PkgAbsences::EmploiTemp.gestion_automatique_absence')])
        ];
    }

}
