<?php

namespace Modules\PkgAbsences\Models;

use Carbon\Carbon;
use Modules\PkgAbsences\Models\Base\BaseSeanceFormation;

class SeanceFormation extends BaseSeanceFormation
{
    public array $statInvalidationDomains = [
        ['domain' => 'seances', 'groupe_path' => 'seancePlanning.groupe_id'],
        ['domain' => 'presences', 'groupe_path' => 'seancePlanning.groupe_id'],
        ['domain' => 'centre', 'groupe_path' => null],
    ];

    protected $casts = [
        'date_seance' => 'date:Y-m-d',
        'est_cloturee' => 'boolean',
        'forcer_confirmation_apprenant' => 'boolean',
        'est_creee_automatiquement' => 'boolean',
    ];

    /**
     * Accès direct au formateur via la séance planning et l'emploi du temps (3NF).
     */
    public function getFormateurAttribute()
    {
        return $this->seancePlanning?->emploiTemps?->formateur;
    }

    /**
     * Accès direct au groupe via la séance planning (3NF).
     */
    public function getGroupeAttribute()
    {
        return $this->seancePlanning?->groupe;
    }

    /**
     * Accès direct au code de séance (S1, S2, S3) via la séance planning (3NF).
     */
    public function getCodeSeanceAttribute(): ?string
    {
        return $this->seancePlanning?->code_seance;
    }

    public function generateReference(): string
    {
        $date = $this->date_seance instanceof Carbon
            ? $this->date_seance->format('Ymd')
            : ($this->date_seance ? Carbon::parse($this->date_seance)->format('Ymd') : date('Ymd'));

        return sprintf(
            'SF-SP%s-%s',
            $this->seance_planning_id ?? 0,
            $date
        );
    }

    public function __toString()
    {
        $date = $this->date_seance instanceof Carbon
            ? $this->date_seance->format('d/m/Y')
            : ($this->date_seance ?? '');

        $planningLabel = $this->relationLoaded('seancePlanning') && $this->seancePlanning
            ? (string) $this->seancePlanning
            : ('Séance #' . ($this->seance_planning_id ?? $this->id));

        return trim("{$planningLabel} ({$date})");
    }
}
