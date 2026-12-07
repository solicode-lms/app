<?php

namespace Modules\PkgWidgets\App\Requests;

use Modules\PkgWidgets\App\Requests\Base\BaseWidgetUtilisateurRequest;

class WidgetUtilisateurRequest extends BaseWidgetUtilisateurRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'ordre' => 'nullable|integer',
            'user_id' => 'required|integer',
            'widget_id' => 'required|integer',
            'titre' => 'nullable|string|max:255',
            'sous_titre' => 'nullable|string|max:255',
            'visible' => 'nullable|boolean',
        ]);
    }
}
