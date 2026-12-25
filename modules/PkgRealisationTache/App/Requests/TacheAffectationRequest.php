<?php

namespace Modules\PkgRealisationTache\App\Requests;

use Modules\PkgRealisationTache\App\Requests\Base\BaseTacheAffectationRequest;

class TacheAffectationRequest extends BaseTacheAffectationRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['seuil_live_coding'] = 'nullable|integer|min:0|max:100';

        return $rules;
    }
}
