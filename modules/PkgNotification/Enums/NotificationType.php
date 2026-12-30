<?php

namespace Modules\PkgNotification\Enums;

/**
 * Enumération des types de Notifications.
 */
enum NotificationType: string
{
    case NOUVELLE_TACHE = 'nouvelle_tache';
    case TACHE_VALIDEE = 'tache_validee';
    case TACHE_REJETEE = 'tache_rejetee';
    case NOUVEAU_PROJET = 'nouveau_projet';
    case FEEDBACK_FORMATEUR = 'feedback_formateur';
    case LIVE_CODING = 'live_coding';
    case COMMENTAIRE_TACHE = 'commentaire_tache';
    case REVISION_TACHE = 'revision_tache';
    case ACCOMPAGNEMENT_TRAITE = 'accompagnement_traite';
    case BESOIN_AIDE = 'besoin_aide';
    case TACHE_EN_PAUSE = 'tache_en_pause';
    case ABSENCE_SIGNALEE = 'absence_signalee';
    case QCM_ASSIGNE = 'qcm_assigne';
    case EVALUATION_NOTE = 'evaluation_note';
    case RATTRAPAGE = 'rattrapage';
    case DEADLINE_PROCHE = 'deadline_proche';
    case AUTOFORMATION_DISPONIBLE = 'autoformation_disponible';
    case BADGE_OBTENU = 'badge_obtenu';
    case MESSAGE_GENERAL = 'message_general'; // Notification sans contexte spécifique

    /**
     * Récupérer le libellé humain du type de notification.
     */
    public function label(): string
    {
        return match($this) {
            self::NOUVELLE_TACHE => 'Nouvelle tâche assignée',
            self::TACHE_VALIDEE => 'Tâche validée',
            self::TACHE_REJETEE => 'Tâche non validée',
            self::NOUVEAU_PROJET => 'Nouveau projet de réalisation',
            self::FEEDBACK_FORMATEUR => 'Nouveau feedback reçu',
            self::LIVE_CODING => 'Passage en Live Coding',
            self::COMMENTAIRE_TACHE => 'Message dans le chat de tâche',
            self::REVISION_TACHE => 'Révision demandée sur une tâche',
            self::ACCOMPAGNEMENT_TRAITE => 'Accompagnement mis à jour',
            self::BESOIN_AIDE => 'Demande d’aide sur une tâche',
            self::TACHE_EN_PAUSE => 'Tâche mise en pause',
            self::ABSENCE_SIGNALEE => 'Absence enregistrée sur séance',
            self::QCM_ASSIGNE => 'Nouveau QCM disponible',
            self::EVALUATION_NOTE => 'Note d’évaluation attribuée',
            self::RATTRAPAGE => 'Passage en rattrapage',
            self::DEADLINE_PROCHE => 'Deadline imminente',
            self::AUTOFORMATION_DISPONIBLE => 'Nouvelle auto-formation disponible',
            self::BADGE_OBTENU => 'Nouveau badge obtenu',
            self::MESSAGE_GENERAL => 'Notification générale',
        };
    }
}
