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
            self::DISPONIBLE => 'badge-success',
            self::AUCUN_ENREGISTREMENT => 'badge-info',
            self::DONNEE_INCOMPLETE => 'badge-warning',
            self::NON_CALCULABLE => 'badge-secondary',
            self::SOURCE_EN_ERREUR => 'badge-danger',
            self::DONNEE_ANCIENNE => 'badge-warning',
            self::ACCES_INTERDIT => 'badge-dark',
        };
    }

    public function alertClass(): string
    {
        return match ($this) {
            self::DISPONIBLE => 'alert-light',
            self::AUCUN_ENREGISTREMENT => 'alert-light border text-muted',
            self::DONNEE_INCOMPLETE => 'alert-warning',
            self::NON_CALCULABLE => 'alert-secondary',
            self::SOURCE_EN_ERREUR => 'alert-danger',
            self::DONNEE_ANCIENNE => 'alert-warning',
            self::ACCES_INTERDIT => 'alert-dark',
        };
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
