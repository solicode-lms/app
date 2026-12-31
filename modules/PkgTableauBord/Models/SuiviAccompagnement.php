<?php

namespace Modules\PkgTableauBord\Models;

use Modules\PkgTableauBord\Models\Base\BaseSuiviAccompagnement;

class SuiviAccompagnement extends BaseSuiviAccompagnement
{
    public array $statInvalidationDomains = [
        ['domain' => 'accompagnements', 'groupe_path' => 'realisationTache.realisationProjet.affectationProjet.groupe_id'],
        ['domain' => 'centre', 'groupe_path' => null],
    ];

    public const TYPE_INDIVIDUELLE = 'INDIVIDUELLE';
    public const TYPE_TRINOME = 'TRINOME_ENTRAIDE';
    public const TYPE_TRINOME_SOUTIEN = 'TRINOME_SOUTIEN';
    public const TYPE_ATELIER_SOUTIEN = 'ATELIER_SOUTIEN';
    public const TYPE_ENVIRONNEMENT_DEV = 'ENVIRONNEMENT_DEV';

    protected $casts = [
        'est_traite' => 'boolean',
        'est_resolu' => 'boolean',
        'traite_le' => 'datetime',
    ];

    /**
     * Retourne la liste canonique des types d'accompagnement valides.
     *
     * @return array<int, string>
     */
    public static function getTypesValides(): array
    {
        return [
            self::TYPE_INDIVIDUELLE,
            self::TYPE_TRINOME,
            self::TYPE_TRINOME_SOUTIEN,
            self::TYPE_ATELIER_SOUTIEN,
            self::TYPE_ENVIRONNEMENT_DEV,
        ];
    }

    /**
     * Retourne les libellés lisibles des types d'accompagnement.
     *
     * @return array<string, string>
     */
    public static function getTypeLabels(): array
    {
        return [
            self::TYPE_INDIVIDUELLE => 'Individuelle',
            self::TYPE_TRINOME => 'Trinôme entraide',
            self::TYPE_TRINOME_SOUTIEN => 'Trinôme soutien',
            self::TYPE_ATELIER_SOUTIEN => 'Atelier de soutien',
            self::TYPE_ENVIRONNEMENT_DEV => 'Environnement de développement',
        ];
    }

    /**
     * Génère une référence métier unique pour un suivi d'accompagnement.
     */
    public function generateReference(): string
    {
        return 'SUIVI_' . ($this->realisation_tache_id ?? 0) . '_' . date('Ymd') . '_' . uniqid();
    }
}
