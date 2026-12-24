<?php
// Gapp v3



namespace Modules\PkgCreationTache\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgCreationTache\Models\Tache;

class BaseTacheRequest extends FormRequest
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
            'ordre' => 'nullable|integer',
            'priorite' => 'nullable|integer',
            'titre' => 'required|string|max:255',
            'projet_id' => 'required',
            'description' => 'nullable|string',
            'dateDebut' => 'nullable',
            'dateFin' => 'nullable',
            'note' => 'nullable',
            'equipe_projet_id' => 'nullable',
            'phase_projet_id' => 'nullable',
            'is_live_coding_task' => 'nullable|boolean',
            'phase_evaluation_id' => 'nullable',
            'chapitre_id' => 'nullable',
            'seuil_live_coding' => 'nullable|integer',
            'livrables' => 'nullable|array',
            'mobilisation_ua_id' => 'nullable',
            'projet_origine_note_id' => 'nullable'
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
            'ordre.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.ordre')]),
            'priorite.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.priorite')]),
            'titre.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.titre')]),
            'titre.max' => __('validation.titreMax'),
            'projet_id.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.projet_id')]),
            'description.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.description')]),
            'dateDebut.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.dateDebut')]),
            'dateFin.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.dateFin')]),
            'note.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.note')]),
            'equipe_projet_id.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.equipe_projet_id')]),
            'phase_projet_id.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.phase_projet_id')]),
            'is_live_coding_task.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.is_live_coding_task')]),
            'phase_evaluation_id.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.phase_evaluation_id')]),
            'chapitre_id.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.chapitre_id')]),
            'seuil_live_coding.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.seuil_live_coding')]),
            'livrables.required' => __('validation.required', ['attribute' => __('PkgCreationProjet::livrable.plural')]),
            'livrables.array' => __('validation.array', ['attribute' => __('PkgCreationProjet::livrable.plural')]),
            'mobilisation_ua_id.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.mobilisation_ua_id')]),
            'projet_origine_note_id.required' => __('validation.required', ['attribute' => __('PkgCreationTache::tache.projet_origine_note_id')])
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
            'livrables' => $this->has('livrables') ? $this->livrables : []
        ]);
    }
}
