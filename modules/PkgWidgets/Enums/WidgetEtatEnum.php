<?php

namespace Modules\PkgWidgets\Enums;

/**
 * Les 7 états d'affichage fiables d'un widget (interdit d'afficher `0` sur donnée manquante ou calcul en cours).
 */
enum WidgetEtatEnum: string
{
    case DISPONIBLE = 'DISPONIBLE';
    case AUCUN_ENREGISTREMENT = 'AUCUN_ENREGISTREMENT';
    case DONNEE_INCOMPLETE = 'DONNEE_INCOMPLETE';
    case NON_CALCULABLE = 'NON_CALCULABLE';
    case SOURCE_EN_ERREUR = 'SOURCE_EN_ERREUR';
    case DONNEE_ANCIENNE = 'DONNEE_ANCIENNE';
    case ACCES_INTERDIT = 'ACCES_INTERDIT';

    public function label(): string
    {
        return match ($this) {
            self::DISPONIBLE => __('Disponible'),
            self::AUCUN_ENREGISTREMENT => __('Aucun enregistrement'),
            self::DONNEE_INCOMPLETE => __('Donnée incomplète'),
            self::NON_CALCULABLE => __('Non calculable'),
            self::SOURCE_EN_ERREUR => __('Source en erreur'),
            self::DONNEE_ANCIENNE => __('Donnée ancienne'),
            self::ACCES_INTERDIT => __('Accès interdit'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::DISPONIBLE => 'aui-badge-success',
            self::AUCUN_ENREGISTREMENT => 'aui-badge-info',
            self::DONNEE_INCOMPLETE => 'aui-badge-amber',
            self::NON_CALCULABLE => 'aui-badge-neutral',
            self::SOURCE_EN_ERREUR => 'aui-badge-danger',
            self::DONNEE_ANCIENNE => 'aui-badge-warning',
            self::ACCES_INTERDIT => 'aui-badge-neutral',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::DISPONIBLE => 'success',
            self::AUCUN_ENREGISTREMENT => 'info',
            self::DONNEE_INCOMPLETE => 'amber',
            self::NON_CALCULABLE => 'neutral',
            self::SOURCE_EN_ERREUR => 'danger',
            self::DONNEE_ANCIENNE => 'warning',
            self::ACCES_INTERDIT => 'neutral',
        };
    }

    public function alertClass(): string
    {
        return $this->tone();
    }

    public function icon(): string
    {
        return match ($this) {
            self::DISPONIBLE => 'fas fa-check-circle',
            self::AUCUN_ENREGISTREMENT => 'fas fa-inbox',
            self::DONNEE_INCOMPLETE => 'fas fa-exclamation-circle',
            self::NON_CALCULABLE => 'fas fa-hourglass-half',
            self::SOURCE_EN_ERREUR => 'fas fa-exclamation-triangle',
            self::DONNEE_ANCIENNE => 'fas fa-history',
            self::ACCES_INTERDIT => 'fas fa-lock',
        };
    }
}
