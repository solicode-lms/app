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

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);

        // Évite l'erreur SQL "Subquery returns more than 1 row" en contexte multi-années.
        $sql = "SELECT f.nom AS filiere_nom
        FROM apprenants a
        JOIN apprenant_groupe ag ON a.id = ag.apprenant_id
        JOIN groupes g ON ag.groupe_id = g.id
        JOIN filieres f ON g.filiere_id = f.id
        WHERE a.id = apprenants.id
        ORDER BY g.annee_formation_id DESC, g.id DESC
        LIMIT 1";
        $this->addDynamicAttribute('nom_filiere', $sql);
    }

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
