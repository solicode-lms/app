<?php
// Gapp v3



namespace Modules\PkgGapp\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BaseFicheIaDirectiveRequest extends FormRequest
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
            'gapp_entity_id' => 'nullable',
            'scope' => 'required|string|max:255',
            'target_key' => 'nullable|string|max:255',
            'type_demande' => 'required|string|max:255',
            'statut' => 'nullable|string|max:255',
            'demande_concepteur' => 'required|string',
            'contexte_snapshot' => 'nullable|string',
            'reponse_ia' => 'nullable|string',
            'custom_work_approvals' => 'nullable|string',
            'sent_at' => 'nullable|string|max:255',
            'answered_at' => 'nullable|string|max:255',
            'applied_at' => 'nullable|string|max:255'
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
            'gapp_entity_id.required' => __('validation.required', ['attribute' => __('PkgGapp::ficheIaDirective.gapp_entity_id')]),
            'scope.required' => __('validation.required', ['attribute' => __('PkgGapp::ficheIaDirective.scope')]),
            'scope.max' => __('validation.scopeMax'),
            'target_key.required' => __('validation.required', ['attribute' => __('PkgGapp::ficheIaDirective.target_key')]),
            'target_key.max' => __('validation.target_keyMax'),
            'type_demande.required' => __('validation.required', ['attribute' => __('PkgGapp::ficheIaDirective.type_demande')]),
            'type_demande.max' => __('validation.type_demandeMax'),
            'statut.required' => __('validation.required', ['attribute' => __('PkgGapp::ficheIaDirective.statut')]),
            'statut.max' => __('validation.statutMax'),
            'demande_concepteur.required' => __('validation.required', ['attribute' => __('PkgGapp::ficheIaDirective.demande_concepteur')]),
            'contexte_snapshot.required' => __('validation.required', ['attribute' => __('PkgGapp::ficheIaDirective.contexte_snapshot')]),
            'reponse_ia.required' => __('validation.required', ['attribute' => __('PkgGapp::ficheIaDirective.reponse_ia')]),
            'custom_work_approvals.required' => __('validation.required', ['attribute' => __('PkgGapp::ficheIaDirective.custom_work_approvals')]),
            'sent_at.required' => __('validation.required', ['attribute' => __('PkgGapp::ficheIaDirective.sent_at')]),
            'sent_at.max' => __('validation.sent_atMax'),
            'answered_at.required' => __('validation.required', ['attribute' => __('PkgGapp::ficheIaDirective.answered_at')]),
            'answered_at.max' => __('validation.answered_atMax'),
            'applied_at.required' => __('validation.required', ['attribute' => __('PkgGapp::ficheIaDirective.applied_at')]),
            'applied_at.max' => __('validation.applied_atMax')
        ];
    }

}
