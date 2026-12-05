<?php
// Gapp v3



namespace Modules\PkgFormation\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgFormation\Models\Formateur;

class BaseFormateurRequest extends FormRequest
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
            'matricule' => 'required|string|max:255',
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'prenom_arab' => 'nullable|string|max:255',
            'specialites' => 'nullable|array',
            'nom_arab' => 'nullable|string|max:255',
            'groupes' => 'nullable|array',
            'email' => 'nullable|string|max:255',
            'tele_num' => 'nullable|string|max:255',
            'adresse' => 'nullable|string|max:255',
            'diplome' => 'nullable|string|max:255',
            'echelle' => 'nullable|integer',
            'echelon' => 'nullable|integer',
            'profile_image' => 'nullable|string|max:255',
            'user_id' => 'nullable'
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
            'matricule.required' => __('validation.required', ['attribute' => __('PkgFormation::formateur.matricule')]),
            'matricule.max' => __('validation.matriculeMax'),
            'nom.required' => __('validation.required', ['attribute' => __('PkgFormation::formateur.nom')]),
            'nom.max' => __('validation.nomMax'),
            'prenom.required' => __('validation.required', ['attribute' => __('PkgFormation::formateur.prenom')]),
            'prenom.max' => __('validation.prenomMax'),
            'prenom_arab.required' => __('validation.required', ['attribute' => __('PkgFormation::formateur.prenom_arab')]),
            'prenom_arab.max' => __('validation.prenom_arabMax'),
            'specialites.required' => __('validation.required', ['attribute' => __('PkgFormation::specialite.plural')]),
            'specialites.array' => __('validation.array', ['attribute' => __('PkgFormation::specialite.plural')]),
            'nom_arab.required' => __('validation.required', ['attribute' => __('PkgFormation::formateur.nom_arab')]),
            'nom_arab.max' => __('validation.nom_arabMax'),
            'groupes.required' => __('validation.required', ['attribute' => __('PkgApprenants::groupe.plural')]),
            'groupes.array' => __('validation.array', ['attribute' => __('PkgApprenants::groupe.plural')]),
            'email.required' => __('validation.required', ['attribute' => __('PkgFormation::formateur.email')]),
            'email.max' => __('validation.emailMax'),
            'tele_num.required' => __('validation.required', ['attribute' => __('PkgFormation::formateur.tele_num')]),
            'tele_num.max' => __('validation.tele_numMax'),
            'adresse.required' => __('validation.required', ['attribute' => __('PkgFormation::formateur.adresse')]),
            'adresse.max' => __('validation.adresseMax'),
            'diplome.required' => __('validation.required', ['attribute' => __('PkgFormation::formateur.diplome')]),
            'diplome.max' => __('validation.diplomeMax'),
            'echelle.required' => __('validation.required', ['attribute' => __('PkgFormation::formateur.echelle')]),
            'echelon.required' => __('validation.required', ['attribute' => __('PkgFormation::formateur.echelon')]),
            'profile_image.required' => __('validation.required', ['attribute' => __('PkgFormation::formateur.profile_image')]),
            'profile_image.max' => __('validation.profile_imageMax'),
            'user_id.required' => __('validation.required', ['attribute' => __('PkgFormation::formateur.user_id')])
        ];
    }

    /**
     * Prépare et sanitize les données avant la validation.
     *
     * - Pour les relations ManyToMany, on s'assure que le champ est toujours un tableau (vide si non fourni).
     * - Pour les champs éditables par rôles, on délègue au service la sanitation en fonction de l'utilisateur.
     *
     * @return void
     */
    protected function prepareForValidation()
    {
        $this->merge([
            'specialites' => $this->has('specialites') ? $this->specialites : [],
            'groupes' => $this->has('groupes') ? $this->groupes : []
        ]);
    }
}
