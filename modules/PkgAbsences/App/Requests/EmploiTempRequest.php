<?php

namespace Modules\PkgAbsences\App\Requests;

use Modules\PkgAbsences\App\Requests\Base\BaseEmploiTempRequest;

class EmploiTempRequest extends BaseEmploiTempRequest
{
    /**
     * Rend est_actif et gestion_automatique_absence optionnels.
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['est_actif'] = 'sometimes|boolean';
        $rules['gestion_automatique_absence'] = 'sometimes|nullable|boolean';

        return $rules;
    }
}
