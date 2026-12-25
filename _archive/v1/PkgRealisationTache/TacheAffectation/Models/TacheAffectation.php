<?php


namespace Modules\PkgRealisationTache\Models;
use Modules\PkgRealisationTache\Models\Base\BaseTacheAffectation;

class TacheAffectation extends BaseTacheAffectation
{
    protected $casts = [
        'apprenant_live_coding_cache' => 'array',
        'date_fin_live_coding_collectif' => 'datetime',
    ];

    public function getFillable()
    {
        return array_values(array_unique(array_merge(parent::getFillable(), [
            'date_fin_live_coding_collectif',
        ])));
    }

    /**
     * Retourne le seuil effectif de réalisation pour déclencher le Live Coding.
     * Cascade de priorité :
     * 1. Seuil spécifique porté par la TacheAffectation (réglage groupe / widget)
     * 2. Seuil explicite de la Tâche (si renseigné)
     * 3. Seuil de l'Affectation de projet du groupe (si renseigné)
     * 4. Valeur par défaut : 50%
     *
     * @return int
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
}
