<?php

namespace Modules\PkgApprenants\Models;

use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Services\ViewStateService;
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
        // Afficher par défaut uniquement les apprenants actifs, sauf si un filtre `actif` est explicitement fourni (V3 stateless ou V1 ViewState).
        static::addGlobalScope('inactif', function (Builder $builder) {
            if (app()->bound('request')) {
                $request = request();
                $actifQuery = $request->query('actif');
                $actifFilter = $request->input('filters.actif');
                if (($actifQuery !== null && $actifQuery !== '') || ($actifFilter !== null && $actifFilter !== '')) {
                    return;
                }
            }

            if (app()->bound(ViewStateService::class)) {
                $filters = app(ViewStateService::class)->getFilterVariables('apprenant');
                if (is_array($filters) && array_key_exists('actif', $filters)) {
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
