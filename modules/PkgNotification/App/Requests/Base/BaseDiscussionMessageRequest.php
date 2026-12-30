<?php
// Gapp v3



namespace Modules\PkgNotification\App\Requests\Base;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\PkgNotification\Models\DiscussionMessage;

class BaseDiscussionMessageRequest extends FormRequest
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
            'discussion_id' => 'required',
            'user_id' => 'required',
            'contenu' => 'required|string'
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
            'discussion_id.required' => __('validation.required', ['attribute' => __('PkgNotification::discussionMessage.discussion_id')]),
            'user_id.required' => __('validation.required', ['attribute' => __('PkgNotification::discussionMessage.user_id')]),
            'contenu.required' => __('validation.required', ['attribute' => __('PkgNotification::discussionMessage.contenu')])
        ];
    }

}
