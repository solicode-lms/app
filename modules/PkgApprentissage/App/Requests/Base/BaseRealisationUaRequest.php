<?php
// Gapp v3



namespace Modules\PkgApprentissage\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgApprentissage\Models\RealisationUa;

class BaseRealisationUaRequest extends FormRequest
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
            'unite_apprentissage_id' => 'required',
            'realisation_micro_competence_id' => 'required',
            'etat_realisation_ua_id' => 'nullable',
            'progression_cache' => 'required',
            'note_cache' => 'nullable',
            'bareme_cache' => 'nullable',
            'bareme_non_evalue_cache' => 'required',
            'note_cc_cache' => 'nullable',
            'date_debut' => 'nullable',
            'bareme_cc_cache' => 'nullable',
            'date_fin' => 'nullable',
            'dernier_update' => 'nullable',
            'commentaire_formateur' => 'nullable|string',
            'progression_ideal_cache' => 'required',
            'pourcentage_non_valide_cache' => 'required',
            'taux_rythme_cache' => 'required'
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
            'unite_apprentissage_id.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.unite_apprentissage_id')]),
            'realisation_micro_competence_id.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.realisation_micro_competence_id')]),
            'etat_realisation_ua_id.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.etat_realisation_ua_id')]),
            'progression_cache.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.progression_cache')]),
            'note_cache.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.note_cache')]),
            'bareme_cache.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.bareme_cache')]),
            'bareme_non_evalue_cache.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.bareme_non_evalue_cache')]),
            'note_cc_cache.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.note_cc_cache')]),
            'date_debut.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.date_debut')]),
            'bareme_cc_cache.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.bareme_cc_cache')]),
            'date_fin.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.date_fin')]),
            'dernier_update.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.dernier_update')]),
            'commentaire_formateur.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.commentaire_formateur')]),
            'progression_ideal_cache.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.progression_ideal_cache')]),
            'pourcentage_non_valide_cache.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.pourcentage_non_valide_cache')]),
            'taux_rythme_cache.required' => __('validation.required', ['attribute' => __('PkgApprentissage::realisationUa.taux_rythme_cache')])
        ];
    }

}
