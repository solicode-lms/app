<?php

namespace Modules\PkgRealisationProjets\Models;

use Modules\PkgRealisationProjets\Models\Base\BaseAffectationProjet;

class AffectationProjet extends BaseAffectationProjet
{
    protected $with = [
        'projet',
        'projet.formateur',
        'projet.formateur.groupes',
        'groupe',
    ];

    public function __toString()
    {
        $formateur = $this->projet->formateur ?? null;

        if ($formateur && $formateur->groupes->count() === 1) {
            return (string) $this->projet->titre;
        }

        return (string) $this->projet?->titre . ' [' . ($this->groupe?->code ?? 'Groupe inconnu') . ']';
    }

    public function generateReference(): string
    {
        $refGroup = !empty($this->sousGroupe)
            ? $this->sousGroupe->reference
            : $this->groupe?->reference;

        return ($this->projet?->reference ?? 'PRJ') . '.' . ($refGroup ?? 'GRP');
    }

    /**
     * Calcule la moyenne arrondie du seuil de blocage existant dans le système.
     * Repli sur 30 minutes si aucune donnée n'est présente.
     */
    public static function getMoyenneSeuilBlocage(): int
    {
        $avg = static::whereNotNull('seuil_blocage_minutes')->avg('seuil_blocage_minutes');

        return $avg ? (int) round($avg) : 30;
    }

    /**
     * Retourne le seuil de réalisation Live Coding configuré pour l'affectation.
     */
    public function getSeuilLiveCoding(): int
    {
        return (int) ($this->seuil_live_coding ?? 50);
    }
}
