<?php

namespace Modules\PkgAbsences\App\Requests;

use Modules\PkgAbsences\App\Requests\Base\BaseEmploiTempRequest;

class EmploiTempRequest extends BaseEmploiTempRequest
{
    /**
     * Rend le champ est_actif optionnel (checkbox pouvant être décochée).
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['est_actif'] = 'sometimes|boolean';
        $rules['gestion_automatique_absence'] = 'sometimes|nullable|boolean';

        return $rules;
    }
}
