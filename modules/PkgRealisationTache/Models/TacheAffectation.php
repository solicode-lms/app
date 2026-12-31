<?php

namespace Modules\PkgRealisationTache\Models;

use Modules\PkgRealisationTache\Models\Base\BaseTacheAffectation;

class TacheAffectation extends BaseTacheAffectation
{
    public array $statInvalidationDomains = [
        ['domain' => 'live_coding', 'groupe_path' => 'affectationProjet.groupe_id'],
        ['domain' => 'taches', 'groupe_path' => 'affectationProjet.groupe_id'],
    ];

    protected $casts = [
        'apprenant_live_coding_cache' => 'array',
        'date_fin_live_coding_collectif' => 'datetime',
        'date_live_coding_planifiee' => 'datetime',
    ];

    public function getFillable()
    {
        return array_values(array_unique(array_merge(parent::getFillable(), [
            'date_fin_live_coding_collectif',
            'date_live_coding_planifiee',
        ])));
    }

    /**
     * Retourne le seuil effectif de réalisation pour déclencher le Live Coding.
     */
    public function getSeuilLiveCoding(): int
    {
        if (!is_null($this->seuil_live_coding)) {
            return (int) $this->seuil_live_coding;
        }

        if ($this->tache && !is_null($this->tache->seuil_live_coding)) {
            return (int) $this->tache->seuil_live_coding;
        }

        if ($this->affectationProjet && !is_null($this->affectationProjet->seuil_live_coding)) {
            return (int) $this->affectationProjet->seuil_live_coding;
        }

        return 50;
    }

    public function __toString()
    {
        $tacheTitre = $this->tache?->titre;
        if ($tacheTitre) {
            return (string) $tacheTitre;
        }

        return (string) ($this->id ?? '');
    }
}
