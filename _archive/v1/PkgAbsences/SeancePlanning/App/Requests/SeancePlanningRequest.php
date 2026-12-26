<?php

namespace Modules\PkgAbsences\App\Requests;

use Modules\PkgAbsences\App\Requests\Base\BaseSeancePlanningRequest;

class SeancePlanningRequest extends BaseSeancePlanningRequest
{
    /**
     * Corrige la règle jour_semaine (1..7) et contraint code_seance à S1, S2, S3.
     */
    public function rules(): array
    {
        return [
            'emploi_temps_id' => 'required|integer|exists:emploi_temps,id',
            'groupe_id' => 'required|integer|exists:groupes,id',
            'jour_semaine' => 'required|integer|min:1|max:7',
            'code_seance' => 'required|string|in:S1,S2,S3',
            'est_confirmee' => 'sometimes|boolean',
            'remarque' => 'nullable|string',
        ];
    }
}
