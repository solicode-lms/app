<?php

namespace Modules\PkgAbsences\App\Requests;

use Modules\PkgAbsences\App\Requests\Base\BaseSeanceFormationRequest;

class SeanceFormationRequest extends BaseSeanceFormationRequest
{
    /**
     * Autorise soit le choix direct d'une séance planning, soit la saisie manuelle (groupe + code séance)
     * qui déclenche la création automatique de la séance planning associée.
     */
    public function rules(): array
    {
        return [
            'seance_planning_id' => 'required_without_all:groupe_id,code_seance|nullable|integer|exists:seance_plannings,id',
            'groupe_id' => 'required_without:seance_planning_id|nullable|integer|exists:groupes,id',
            'code_seance' => 'required_without:seance_planning_id|nullable|string|in:S1,S2,S3',
            'date_seance' => 'required|date',
            'remarque' => 'nullable|string',
            'est_cloturee' => 'sometimes|boolean',
            'forcer_confirmation_apprenant' => 'sometimes|boolean',
        ];
    }
}
