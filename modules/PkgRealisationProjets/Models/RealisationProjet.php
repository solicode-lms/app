<?php

namespace Modules\PkgRealisationProjets\Models;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Modules\PkgRealisationProjets\Models\Base\BaseRealisationProjet;

class RealisationProjet extends BaseRealisationProjet
{
    public array $statInvalidationDomains = [
        ['domain' => 'live_coding', 'groupe_path' => 'affectationProjet.groupe_id'],
        ['domain' => 'taches', 'groupe_path' => 'affectationProjet.groupe_id'],
        ['domain' => 'centre', 'groupe_path' => null],
    ];

    protected $with = [
        'affectationProjet',
        'apprenant',
        'etatsRealisationProjet',
    ];

    public function __toString()
    {
        return ($this->affectationProjet ?? '') . '-' . ($this->apprenant ?? '');
    }

    protected function casts(): array
    {
        return [
            'cache_est_valide_prototype_premier_essai' => 'boolean',
            'cache_nombre_tentatives_prototype' => 'integer',
            'cache_date_validation_prototype' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('apprenant_actif', function (Builder $builder) {
            $builder->whereHas('apprenant', function ($q) {
                $q->where('actif', true);
            });
        });
    }

    /**
     * Calcule la note recalibrée selon l'échelle cible définie sur l'affectation.
     *
     * @return float Note recalculée (2 décimales) ou note brute si pas d'échelle définie
     */
    public function calculerNoteAvecEchelle(): float
    {
        $noteBrute = (float) ($this->note_cache ?? 0);
        $baremeTotal = (float) ($this->bareme_cache ?? 0);

        if ($baremeTotal <= 0) {
            return round($noteBrute, 2);
        }

        $echelle = $this->affectationProjet->echelle_note_cible ?? null;
        if (!$echelle || $echelle <= 0) {
            return round($noteBrute, 2);
        }

        $noteRedim = ($noteBrute * $echelle) / $baremeTotal;

        // Règle spécifique : si l'échelle est sur 4, la note doit être un multiple de 0.25
        if ((int) $echelle === 4) {
            $noteRedim = round($noteRedim * 4) / 4;
        }

        return round($noteRedim, 2);
    }

    public function generateReference(): string
    {
        return ($this->affectationProjet?->reference ?? 'AFF') . '-' . ($this->apprenant?->reference ?? 'APR');
    }
}
