<?php

namespace Modules\PkgAbsences\Models;

use Carbon\Carbon;
use Modules\PkgAbsences\Models\Base\BasePresence;

class Presence extends BasePresence
{
    protected $casts = [
        'confirme_apprenant_at' => 'datetime',
        'est_present' => 'boolean',
    ];

    public function generateReference(): string
    {
        return sprintf(
            'PR-SF%s-A%s',
            $this->seance_formation_id ?? 0,
            $this->apprenant_id ?? 0
        );
    }

    public function __toString()
    {
        $apprenant = $this->relationLoaded('apprenant') && $this->apprenant
            ? (string) $this->apprenant
            : ('Apprenant #' . ($this->apprenant_id ?? ''));

        $date = '';
        if ($this->relationLoaded('seanceFormation') && $this->seanceFormation) {
            $dateSeance = $this->seanceFormation->date_seance;
            $date = $dateSeance instanceof Carbon ? $dateSeance->format('d/m/Y') : (string) $dateSeance;
        }

        return $date !== '' ? "{$apprenant} - {$date}" : $apprenant;
    }
}
