<?php

namespace Modules\PkgAbsences\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Modules\PkgAbsences\Models\Base\BaseEmploiTemp;

class EmploiTemp extends BaseEmploiTemp
{
    protected $table = 'emploi_temps';

    protected $casts = [
        'date_debut' => 'date:Y-m-d',
        'date_fin' => 'date:Y-m-d',
        'est_actif' => 'boolean',
        'gestion_automatique_absence' => 'boolean',
    ];

    /**
     * Alias lisible de la relation générée par Gapp vers les séances planifiées.
     */
    public function seancePlannings(): HasMany
    {
        return $this->hasMany(SeancePlanning::class, 'emploi_temps_id', 'id');
    }

    public function generateReference(): string
    {
        $debut = $this->date_debut instanceof Carbon
            ? $this->date_debut->format('Ymd')
            : ($this->date_debut ? Carbon::parse($this->date_debut)->format('Ymd') : date('Ymd'));

        $fin = $this->date_fin instanceof Carbon
            ? $this->date_fin->format('Ymd')
            : ($this->date_fin ? Carbon::parse($this->date_fin)->format('Ymd') : date('Ymd'));

        return sprintf(
            'ET-F%s-%s-%s-%s',
            $this->formateur_id ?? 0,
            $debut,
            $fin,
            Str::upper(Str::random(4))
        );
    }
}
