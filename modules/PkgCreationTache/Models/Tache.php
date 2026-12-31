<?php

namespace Modules\PkgCreationTache\Models;

use Modules\PkgCreationTache\Models\Base\BaseTache;

class Tache extends BaseTache
{
    protected $with = [];

    public function __toString()
    {
        $cleanTitle = self::formatDisplayTitle($this->titre);

        return ($this->priorite ? $this->priorite . ' - ' : '') . $cleanTitle;
    }

    /**
     * Nettoie tout préfixe technique/pédagogique redondant (`Tuto Séquence :`, `Tutoriel :`, `Tuto :`, etc.)
     * pour garantir un affichage homogène des titres de tutoriels et tâches dans toute l'application.
     */
    public static function formatDisplayTitle(?string $rawTitle, ?string $extraPrefix = null): string
    {
        $clean = trim((string) $rawTitle);
        if ($clean === '') {
            return '';
        }

        $clean = (string) preg_replace('/^\d+\s*[-–—]\s*/u', '', $clean);

        $prefixes = [
            'Tutoriel',
            'Tuto Séquence',
            'Tuto Sequence',
            'Tuto Isolé',
            'Tuto Isole',
            'Tuto Atelier',
            'Tuto Tâche',
            'Tuto Tache',
            'Tuto',
            'Atelier',
            'Tâche',
            'Tache',
        ];
        if (is_string($extraPrefix) && trim($extraPrefix) !== '') {
            $prefixes[] = trim($extraPrefix);
        }

        $escaped = array_map(
            static fn (string $prefix): string => preg_quote(trim($prefix), '/'),
            array_values(array_unique(array_filter($prefixes)))
        );

        if (!empty($escaped)) {
            $stripped = trim((string) preg_replace('/^(?:' . implode('|', $escaped) . ')\s*[:\-–—]\s*/iu', '', $clean));
            if ($stripped !== '') {
                $clean = $stripped;
            }
        }

        return $clean;
    }

    public function getDisplayTitleAttribute(): string
    {
        return self::formatDisplayTitle($this->titre);
    }

    public function generateReference(): string
    {
        return ($this->projet?->reference ?? 'PRJ') . '-' . ($this->titre ?? '');
    }

    /**
     * Détermine si la tâche est une épreuve de Prototype (Phase d'évaluation N2).
     *
     * @return bool
     */
    public function isPrototype(): bool
    {
        return optional($this->phaseEvaluation)->code === 'N2';
    }

    /**
     * Retourne le seuil de réalisation pour le déclenchement du Live Coding.
     * Retourne null si aucun seuil spécifique n'est défini (héritage affectation).
     *
     * @return int|null
     */
    public function getSeuilLiveCoding(): ?int
    {
        return !is_null($this->seuil_live_coding) ? (int) $this->seuil_live_coding : null;
    }
}
