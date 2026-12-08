<?php
// Gapp v3



namespace Modules\PkgWidgets\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgWidgets\Models\SnapshotIndicateurRecherche;

class BaseSnapshotIndicateurRechercheRequest extends FormRequest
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
            'code_indicateur' => 'required|string|max:255',
            'widget_reference' => 'required|string|max:255',
            'periode_label' => 'required|string|max:255',
            'date_capture' => 'required',
            'valeur_calculee' => 'nullable|string|max:255',
            'donnees_detail_json' => 'nullable',
            'taille_echantillon' => 'nullable|integer',
            'regle_appliquee' => 'required|string',
            'etat_donnee' => 'required|string|max:255',
            'annee_formation_id' => 'nullable',
            'filiere_id' => 'nullable',
            'groupe_id' => 'nullable',
            'projet_id' => 'nullable'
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
            'code_indicateur.required' => __('validation.required', ['attribute' => __('PkgWidgets::snapshotIndicateurRecherche.code_indicateur')]),
            'code_indicateur.max' => __('validation.code_indicateurMax'),
            'widget_reference.required' => __('validation.required', ['attribute' => __('PkgWidgets::snapshotIndicateurRecherche.widget_reference')]),
            'widget_reference.max' => __('validation.widget_referenceMax'),
            'periode_label.required' => __('validation.required', ['attribute' => __('PkgWidgets::snapshotIndicateurRecherche.periode_label')]),
            'periode_label.max' => __('validation.periode_labelMax'),
            'date_capture.required' => __('validation.required', ['attribute' => __('PkgWidgets::snapshotIndicateurRecherche.date_capture')]),
            'valeur_calculee.required' => __('validation.required', ['attribute' => __('PkgWidgets::snapshotIndicateurRecherche.valeur_calculee')]),
            'valeur_calculee.max' => __('validation.valeur_calculeeMax'),
            'donnees_detail_json.required' => __('validation.required', ['attribute' => __('PkgWidgets::snapshotIndicateurRecherche.donnees_detail_json')]),
            'taille_echantillon.required' => __('validation.required', ['attribute' => __('PkgWidgets::snapshotIndicateurRecherche.taille_echantillon')]),
            'regle_appliquee.required' => __('validation.required', ['attribute' => __('PkgWidgets::snapshotIndicateurRecherche.regle_appliquee')]),
            'etat_donnee.required' => __('validation.required', ['attribute' => __('PkgWidgets::snapshotIndicateurRecherche.etat_donnee')]),
            'etat_donnee.max' => __('validation.etat_donneeMax'),
            'annee_formation_id.required' => __('validation.required', ['attribute' => __('PkgWidgets::snapshotIndicateurRecherche.annee_formation_id')]),
            'filiere_id.required' => __('validation.required', ['attribute' => __('PkgWidgets::snapshotIndicateurRecherche.filiere_id')]),
            'groupe_id.required' => __('validation.required', ['attribute' => __('PkgWidgets::snapshotIndicateurRecherche.groupe_id')]),
            'projet_id.required' => __('validation.required', ['attribute' => __('PkgWidgets::snapshotIndicateurRecherche.projet_id')])
        ];
    }

}
