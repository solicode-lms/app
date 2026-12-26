<?php
// Gapp v3



namespace Modules\PkgQcm\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgQcm\Models\Question;

class BaseQuestionRequest extends FormRequest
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
            'enonce' => 'required|string',
            'explication' => 'nullable|string',
            'type' => 'required|string|max:255',
            'is_actif' => 'nullable|boolean',
            'bareme' => 'nullable',
            'qcm_id' => 'nullable',
            'unite_apprentissage_id' => 'nullable'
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
            'ordre.required' => __('validation.required', ['attribute' => __('PkgQcm::question.ordre')]),
            'enonce.required' => __('validation.required', ['attribute' => __('PkgQcm::question.enonce')]),
            'explication.required' => __('validation.required', ['attribute' => __('PkgQcm::question.explication')]),
            'type.required' => __('validation.required', ['attribute' => __('PkgQcm::question.type')]),
            'type.max' => __('validation.typeMax'),
            'is_actif.required' => __('validation.required', ['attribute' => __('PkgQcm::question.is_actif')]),
            'bareme.required' => __('validation.required', ['attribute' => __('PkgQcm::question.bareme')]),
            'qcm_id.required' => __('validation.required', ['attribute' => __('PkgQcm::question.qcm_id')]),
            'unite_apprentissage_id.required' => __('validation.required', ['attribute' => __('PkgQcm::question.unite_apprentissage_id')])
        ];
    }

}
