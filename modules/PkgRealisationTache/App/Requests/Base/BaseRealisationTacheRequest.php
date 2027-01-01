<?php
// Gapp v3



namespace Modules\PkgRealisationTache\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgRealisationTache\Models\RealisationTache;

class BaseRealisationTacheRequest extends FormRequest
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
            'dateDebut' => 'required',
            'dateFin' => 'nullable',
            'is_parallel_allowed' => 'nullable|boolean',
            'realisation_projet_id' => 'required',
            'tache_id' => 'required',
            'etat_realisation_tache_id' => 'required',
            'note' => 'nullable',
            'is_live_coding' => 'nullable|boolean',
            'cache_nombre_revisions' => 'required|integer',
            'is_rattrapage' => 'nullable|boolean',
            'cache_date_entree_file' => 'nullable',
            'remarques_formateur' => 'nullable|string',
            'remarque_evaluateur' => 'nullable|string',
            'cache_date_debut_live_coding' => 'nullable',
            'remarques_apprenant' => 'nullable|string',
            'cache_delai_attente_minutes' => 'nullable|integer',
            'cache_session_live_coding_id' => 'nullable|string|max:255',
            'tache_affectation_id' => 'required'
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
            'dateDebut.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.dateDebut')]),
            'dateFin.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.dateFin')]),
            'is_parallel_allowed.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.is_parallel_allowed')]),
            'realisation_projet_id.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.realisation_projet_id')]),
            'tache_id.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.tache_id')]),
            'etat_realisation_tache_id.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.etat_realisation_tache_id')]),
            'note.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.note')]),
            'is_live_coding.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.is_live_coding')]),
            'cache_nombre_revisions.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.cache_nombre_revisions')]),
            'is_rattrapage.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.is_rattrapage')]),
            'cache_date_entree_file.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.cache_date_entree_file')]),
            'remarques_formateur.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.remarques_formateur')]),
            'remarque_evaluateur.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.remarque_evaluateur')]),
            'cache_date_debut_live_coding.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.cache_date_debut_live_coding')]),
            'remarques_apprenant.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.remarques_apprenant')]),
            'cache_delai_attente_minutes.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.cache_delai_attente_minutes')]),
            'cache_session_live_coding_id.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.cache_session_live_coding_id')]),
            'cache_session_live_coding_id.max' => __('validation.cache_session_live_coding_idMax'),
            'tache_affectation_id.required' => __('validation.required', ['attribute' => __('PkgRealisationTache::realisationTache.tache_affectation_id')])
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
        // En création, on ne touche pas au payload (même traitement existant)
        $id = $this->route('realisationTache')
        ?? $this->route('realisation_tache')
        ?? null;

        if (!$id) {
            return;
        }

        $model = \Modules\PkgRealisationTache\Models\RealisationTache::find($id);
        if (!$model) {
            return;
        }

        /** @var \Modules\PkgRealisationTache\Services\RealisationTacheService $service */
        $service = app(\Modules\PkgRealisationTache\Services\RealisationTacheService::class);
        $user    = $this->user() ?: \Illuminate\Support\Facades\Auth::user();

        // Déléguer au service la sanitation par rôles
        [$sanitized] = $service->sanitizePayloadByRoles(
            $this->all(),
            $model,
            $user
        );

        // Remplacer la requête par la version nettoyée/merge
        $this->replace($sanitized);
    }
}
