<?php

namespace Modules\PkgApprenants\Models;

use Illuminate\Database\Eloquent\Builder;
use Modules\PkgApprenants\Models\Base\BaseApprenant;

class Apprenant extends BaseApprenant
{
    protected $casts = [
        'date_naissance' => 'date',
    ];

    protected $with = [
        'user',
        'groupes',
    ];

    protected static function booted()
    {
        // Afficher par défaut uniquement les apprenants actifs, sauf si un filtre `actif` est explicitement fourni.
        static::addGlobalScope('inactif', function (Builder $builder) {
            if (app()->bound('request')) {
                $request = request();
                $actifQuery = $request->query('actif');
                $actifFilter = $request->input('filters.actif');
                if (($actifQuery !== null && $actifQuery !== '') || ($actifFilter !== null && $actifFilter !== '')) {
                    return;
                }
            }

            $builder->where('actif', true);
        });
    }

    public function __toString()
    {
        return trim(($this->nom ?? '') . ' ' . ($this->prenom ?? ''));
    }

    public function generateReference(): string
    {
        return (string) $this->matricule;
    }
}
