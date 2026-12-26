<?php

namespace Modules\PkgAbsences\App\Requests;

use Modules\PkgAbsences\App\Requests\Base\BaseSeanceFormationRequest;

class SeanceFormationRequest extends BaseSeanceFormationRequest
{
    /**
     * Exige une Séance Planning valide (qui porte obligatoirement le groupe et le créneau horaire S1-S3).
     */
    public function rules(): array
    {
        return [
            'seance_planning_id' => 'required|integer|exists:seance_plannings,id',
            'date_seance' => 'required|date',
            'remarque' => 'nullable|string',
            'est_cloturee' => 'sometimes|boolean',
            'forcer_confirmation_apprenant' => 'sometimes|boolean',
            'est_creee_automatiquement' => 'sometimes|boolean',
        ];
    }
}
