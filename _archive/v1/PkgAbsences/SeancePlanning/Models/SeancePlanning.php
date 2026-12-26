<?php

namespace Modules\PkgAbsences\Models;

use Modules\PkgAbsences\Models\Base\BaseSeancePlanning;

class SeancePlanning extends BaseSeancePlanning
{
    public const JOURS_SEMAINE = [
        1 => 'Lundi',
        2 => 'Mardi',
        3 => 'Mercredi',
        4 => 'Jeudi',
        5 => 'Vendredi',
        6 => 'Samedi',
        7 => 'Dimanche',
    ];

    protected $casts = [
        'jour_semaine' => 'integer',
        'est_confirmee' => 'boolean',
    ];

    /**
     * Accès direct au formateur via l'emploi du temps parent (3NF).
     */
    public function getFormateurAttribute()
    {
        return $this->emploiTemps?->formateur;
    }

    public function getJourSemaineLabelAttribute(): string
    {
        return self::JOURS_SEMAINE[(int) $this->jour_semaine] ?? ('Jour ' . $this->jour_semaine);
    }

    public function generateReference(): string
    {
        return sprintf(
            'SP-ET%s-G%s-J%s-%s',
            $this->emploi_temps_id ?? 0,
            $this->groupe_id ?? 0,
            $this->jour_semaine ?? 0,
            $this->code_seance ?? 'S1'
        );
    }

    public function __toString()
    {
        $groupe = $this->relationLoaded('groupe') && $this->groupe
            ? ($this->groupe->code ?? $this->groupe->nom)
            : ('G' . ($this->groupe_id ?? ''));

        return trim("{$groupe} - {$this->jour_semaine_label} {$this->code_seance}");
    }
}
