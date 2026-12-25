<?php
// Gapp v3



namespace Modules\PkgTableauBord\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgTableauBord\Models\SuiviAccompagnement;

class BaseSuiviAccompagnementRequest extends FormRequest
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
            'realisation_tache_id' => 'required',
            'type_remediation' => 'required|string|max:255',
            'formateur_id' => 'required',
            'est_traite' => 'required|boolean',
            'diagnostic' => 'nullable|string',
            'traite_le' => 'nullable',
            'constat_accompagnement' => 'nullable|string',
            'est_resolu' => 'required|boolean'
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
            'realisation_tache_id.required' => __('validation.required', ['attribute' => __('PkgTableauBord::suiviAccompagnement.realisation_tache_id')]),
            'type_remediation.required' => __('validation.required', ['attribute' => __('PkgTableauBord::suiviAccompagnement.type_remediation')]),
            'type_remediation.max' => __('validation.type_remediationMax'),
            'formateur_id.required' => __('validation.required', ['attribute' => __('PkgTableauBord::suiviAccompagnement.formateur_id')]),
            'est_traite.required' => __('validation.required', ['attribute' => __('PkgTableauBord::suiviAccompagnement.est_traite')]),
            'diagnostic.required' => __('validation.required', ['attribute' => __('PkgTableauBord::suiviAccompagnement.diagnostic')]),
            'traite_le.required' => __('validation.required', ['attribute' => __('PkgTableauBord::suiviAccompagnement.traite_le')]),
            'constat_accompagnement.required' => __('validation.required', ['attribute' => __('PkgTableauBord::suiviAccompagnement.constat_accompagnement')]),
            'est_resolu.required' => __('validation.required', ['attribute' => __('PkgTableauBord::suiviAccompagnement.est_resolu')])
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
        $id = $this->route('suiviAccompagnement')
        ?? $this->route('suivi_accompagnement')
        ?? null;

        if (!$id) {
            return;
        }

        $model = \Modules\PkgTableauBord\Models\SuiviAccompagnement::find($id);
        if (!$model) {
            return;
        }

        /** @var \Modules\PkgTableauBord\Services\SuiviAccompagnementService $service */
        $service = app(\Modules\PkgTableauBord\Services\SuiviAccompagnementService::class);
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
