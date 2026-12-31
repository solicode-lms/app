<?php

namespace Modules\Core\Menus;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\SysModule;
use Modules\PkgAutorisation\Models\Role;

/**
 * Catalogue code des menus métier par rôle et découverte des routes admin par module.
 */
class MenuRegistry
{
    /**
     * Ordre logique canonique des packages dans les menus Root / Admin.
     *
     * @var array<string, int>
     */
    public const PACKAGE_ORDER = [
        'PkgWidgets' => 1,
        'PkgTableauBord' => 2,
        'PkgFormation' => 3,
        'PkgCompetences' => 4,
        'PkgApprenants' => 5,
        'PkgAbsences' => 6,
        'PkgSessions' => 7,
        'PkgCreationProjet' => 8,
        'PkgCreationTache' => 9,
        'PkgQcm' => 10,
        'PkgRealisationProjets' => 11,
        'PkgRealisationTache' => 12,
        'PkgApprentissage' => 13,
        'PkgEvaluateurs' => 14,
        'PkgNotification' => 15,
        'PkgAutorisation' => 16,
        'Core' => 17,
        'PkgGapp' => 18,
    ];

    /**
     * Retourne l'ensemble des définitions de menus par nom de rôle.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function all(): array
    {
        $definitions = [
            Role::APPRENANT_ROLE => self::apprenantMenu(),
            Role::FORMATEUR_ROLE => self::formateurMenu(),
            Role::ADMIN_FORMATEUR_ROLE => self::adminFormateurMenu(),
            Role::RESPONSABLE_FORMATION_ROLE => self::responsableFormationMenu(),
            Role::EVALUATEUR_ROLE => self::evaluateurMenu(),
            Role::SURVEILLANT_GENERAL_ROLE => self::surveillantGeneralMenu(),
            Role::CHERCHEUR_ROLE => self::chercheurMenu(),
            Role::GAPP_ROLE => self::gappMenu(),
        ];

        $definitions['root'] = self::buildFullAdminMenu('root');

        return $definitions;
    }

    /**
     * Indique si un rôle possède une définition explicite dans le catalogue code.
     */
    public static function hasExplicitDefinition(string $roleName): bool
    {
        return in_array($roleName, [
            Role::APPRENANT_ROLE,
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            Role::RESPONSABLE_FORMATION_ROLE,
            Role::EVALUATEUR_ROLE,
            Role::SURVEILLANT_GENERAL_ROLE,
            Role::CHERCHEUR_ROLE,
            Role::GAPP_ROLE,
            'root',
        ], true);
    }

    /**
     * Retourne la définition de menu du rôle demandé, ou `null` s'il n'est pas défini dans `MenuRegistry`.
     *
     * @return array<int, array<string, mixed>>|null
     */
    public static function forRole(string $roleName): ?array
    {
        return match ($roleName) {
            Role::APPRENANT_ROLE => self::apprenantMenu(),
            Role::FORMATEUR_ROLE => self::formateurMenu(),
            Role::ADMIN_FORMATEUR_ROLE => self::adminFormateurMenu(),
            Role::RESPONSABLE_FORMATION_ROLE => self::responsableFormationMenu(),
            Role::EVALUATEUR_ROLE => self::evaluateurMenu(),
            Role::SURVEILLANT_GENERAL_ROLE => self::surveillantGeneralMenu(),
            Role::CHERCHEUR_ROLE => self::chercheurMenu(),
            Role::GAPP_ROLE => self::gappMenu(),
            'root' => self::buildFullAdminMenu('root'),
            default => null,
        };
    }

    /**
     * Menu épuré de l'apprenant (aucune entrée technique).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function apprenantMenu(): array
    {
        return [
            self::item('menu:apprenant:dashboard', 'Tableau de bord', 'fas fa-home', 'dashboard.index', 'index-widgetUtilisateur', 'admin/tableau-de-bord*', 10, 'PkgWidgets'),
            self::item('menu:apprenant:mes-projets', 'Mes Projets', 'fas fa-laptop', 'realisationProjets.index', 'index-realisationProjet', 'admin/PkgRealisationProjets/realisationProjets*', 20, 'PkgRealisationProjets'),
            self::item('menu:apprenant:mes-taches', 'Mes Tâches', 'fas fa-laptop-code', 'realisationTaches.index', 'index-realisationTache', 'admin/PkgRealisationTache/realisationTaches*', 30, 'PkgRealisationTache'),
            self::item('menu:apprenant:mes-modules', 'Mes notes et Modules', 'fas fa-medal', 'realisationModules.index', 'index-realisationModule', 'admin/PkgApprentissage/realisationModules*', 40, 'PkgApprentissage'),
            self::item('menu:apprenant:mes-qcms', 'Mes QCMs', 'fas fa-flask', 'realisationQcms.index', 'index-realisationQcm', 'admin/PkgQcm/realisationQcms*', 45, 'PkgQcm'),
        ];
    }

    /**
     * Menu structuré par workflow métier pour le formateur.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function formateurMenu(): array
    {
        return [
            self::item('menu:formateur:dashboard', 'Tableau de bord', 'fas fa-home', 'dashboard.index', 'index-widgetUtilisateur', 'admin/tableau-de-bord*', 10, 'PkgWidgets'),
            self::item('menu:formateur:console-pilotage', 'Console de Pilotage', 'fas fa-tachometer-alt', 'consolePilotage.index', null, 'admin/console-pilotage*', 12, 'PkgConsolePilotage'),
            self::item('menu:formateur:groupe-dashboard-config', 'Paramétrage Dashboard', 'fas fa-sliders-h', 'widgetUtilisateurs.groupeDashboard.index', 'index-widgetUtilisateur', 'admin/PkgWidgets/groupe-dashboard-config*', 15, 'PkgWidgets'),

            self::group('menu:formateur:seances-presences', 'Séances & Présences', 'fas fa-calendar-check', 'admin/PkgAbsences*', 20, 'PkgAbsences'),
            self::item('menu:formateur:emploi-temps', 'Emplois du temps', 'fas fa-calendar-alt', 'emploiTemps.index', 'index-emploiTemp', 'admin/PkgAbsences/emploiTemps*', 21, 'PkgAbsences', 'menu:formateur:seances-presences'),
            self::item('menu:formateur:seances', 'Séances de formation', 'fas fa-chalkboard-teacher', 'seanceFormations.index', 'index-seanceFormation', 'admin/PkgAbsences/seanceFormations*', 22, 'PkgAbsences', 'menu:formateur:seances-presences'),
            self::item('menu:formateur:presences', 'Présences', 'fas fa-user-check', 'presences.index', 'index-presence', 'admin/PkgAbsences/presences*', 23, 'PkgAbsences', 'menu:formateur:seances-presences'),
            self::item('menu:formateur:seance-plannings', 'Planification des séances', 'fas fa-clock', 'seancePlannings.index', 'index-seancePlanning', 'admin/PkgAbsences/seancePlannings*', 24, 'PkgAbsences', 'menu:formateur:seances-presences'),

            self::group('menu:formateur:projets-taches', 'Projets & Tâches', 'fas fa-project-diagram', 'admin/PkgSessions*,admin/PkgCreationProjet*,admin/PkgRealisationProjets*,admin/PkgRealisationTache*,admin/PkgTableauBord/suiviAccompagnements*', 30, 'PkgRealisationProjets'),
            self::item('menu:formateur:sessions-formation', 'Sessions de formation', 'fas fa-map', 'sessionFormations.index', 'index-sessionFormation', 'admin/PkgSessions/sessionFormations*', 30, 'PkgSessions', 'menu:formateur:projets-taches'),
            self::item('menu:formateur:projets', 'Projets', 'fas fa-rocket', 'projets.index', 'index-projet', 'admin/PkgCreationProjet/projets*', 31, 'PkgCreationProjet', 'menu:formateur:projets-taches'),
            self::item('menu:formateur:affectations', 'Affectations Projets', 'fas fa-tasks', 'affectationProjets.index', 'index-affectationProjet', 'admin/PkgRealisationProjets/affectationProjets*', 32, 'PkgRealisationProjets', 'menu:formateur:projets-taches'),
            self::item('menu:formateur:realisations-projets', 'Réalisations Projets', 'fas fa-laptop', 'realisationProjets.index', 'index-realisationProjet', 'admin/PkgRealisationProjets/realisationProjets*', 33, 'PkgRealisationProjets', 'menu:formateur:projets-taches'),
            self::item('menu:formateur:realisations-taches', 'Réalisations Tâches', 'fas fa-laptop-code', 'realisationTaches.index', 'index-realisationTache', 'admin/PkgRealisationTache/realisationTaches*', 34, 'PkgRealisationTache', 'menu:formateur:projets-taches'),
            self::item('menu:formateur:live-codings', 'Live Coding', 'fas fa-code', 'liveCodings.index', 'index-liveCoding', 'admin/PkgRealisationTache/liveCodings*', 35, 'PkgRealisationTache', 'menu:formateur:projets-taches'),
            self::item('menu:formateur:revisions', 'Révisions Tâches', 'fas fa-redo', 'revisionTaches.index', 'index-revisionTache', 'admin/PkgRealisationTache/revisionTaches*', 36, 'PkgRealisationTache', 'menu:formateur:projets-taches'),
            self::item('menu:formateur:suivi-accompagnements', "Suivis d'accompagnement", 'fas fa-hands-helping', 'suiviAccompagnements.index', 'index-suiviAccompagnement', 'admin/PkgTableauBord/suiviAccompagnements*', 37, 'PkgTableauBord', 'menu:formateur:projets-taches'),

            self::group('menu:formateur:apprenants-competences', 'Apprenants & Compétences', 'fas fa-user-graduate', 'admin/PkgApprenants*,admin/PkgApprentissage*', 40, 'PkgApprentissage'),
            self::item('menu:formateur:apprenants', 'Apprenants', 'fas fa-id-card', 'apprenants.index', 'index-apprenant', 'admin/PkgApprenants/apprenants*', 41, 'PkgApprenants', 'menu:formateur:apprenants-competences'),
            self::item('menu:formateur:realisations-competences', 'Réalisations Compétences', 'fas fa-award', 'realisationCompetences.index', 'index-realisationCompetence', 'admin/PkgApprentissage/realisationCompetences*', 42, 'PkgApprentissage', 'menu:formateur:apprenants-competences'),
            self::item('menu:formateur:realisations-micro-competences', 'Micro-Compétences', 'fas fa-certificate', 'realisationMicroCompetences.index', 'index-realisationMicroCompetence', 'admin/PkgApprentissage/realisationMicroCompetences*', 43, 'PkgApprentissage', 'menu:formateur:apprenants-competences'),
            self::item('menu:formateur:realisations-modules', 'Réalisations Modules', 'fas fa-medal', 'realisationModules.index', 'index-realisationModule', 'admin/PkgApprentissage/realisationModules*', 44, 'PkgApprentissage', 'menu:formateur:apprenants-competences'),

            self::group('menu:formateur:evaluations-qcm', 'Évaluations & QCM', 'fas fa-vial', 'admin/PkgQcm*', 50, 'PkgQcm'),
            self::item('menu:formateur:qcms', 'QCMs', 'fas fa-file-alt', 'qcms.index', 'index-qcm', 'admin/PkgQcm/qcms*', 51, 'PkgQcm', 'menu:formateur:evaluations-qcm'),
            self::item('menu:formateur:questions', 'Questions', 'fas fa-question', 'questions.index', 'index-question', 'admin/PkgQcm/questions*', 52, 'PkgQcm', 'menu:formateur:evaluations-qcm'),
            self::item('menu:formateur:realisations-qcms', 'Réalisations QCM', 'fas fa-flask', 'realisationQcms.index', 'index-realisationQcm', 'admin/PkgQcm/realisationQcms*', 53, 'PkgQcm', 'menu:formateur:evaluations-qcm'),
        ];
    }

    /**
     * Menu de l'Admin-Formateur.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function adminFormateurMenu(): array
    {
        return [
            self::item('menu:admin-formateur:dashboard', 'Tableau de bord', 'fas fa-home', 'dashboard.index', 'index-widgetUtilisateur', 'admin/tableau-de-bord*', 10, 'PkgWidgets'),

            self::group('menu:admin-formateur:sessions', 'Planification & Sessions', 'fas fa-map-signs', 'admin/PkgSessions*', 20, 'PkgSessions'),
            self::item('menu:admin-formateur:sessions-formation', 'Sessions de formation', 'fas fa-map', 'sessionFormations.index', 'index-sessionFormation', 'admin/PkgSessions/sessionFormations*', 21, 'PkgSessions', 'menu:admin-formateur:sessions'),
            self::item('menu:admin-formateur:alignement-uas', 'Alignements UA', 'fas fa-sliders-h', 'alignementUas.index', 'index-alignementUa', 'admin/PkgSessions/alignementUas*', 22, 'PkgSessions', 'menu:admin-formateur:sessions'),
            self::item('menu:admin-formateur:livrable-sessions', 'Livrables Sessions', 'fas fa-file-alt', 'livrableSessions.index', 'index-livrableSession', 'admin/PkgSessions/livrableSessions*', 23, 'PkgSessions', 'menu:admin-formateur:sessions'),

            self::group('menu:admin-formateur:suivi-pedagogique', 'Suivi Pédagogique', 'fas fa-chart-line', 'admin/PkgApprenants*,admin/PkgCreationProjet*,admin/PkgRealisationProjets*,admin/PkgApprentissage*', 30, 'PkgApprentissage'),
            self::item('menu:admin-formateur:apprenants', 'Apprenants', 'fas fa-id-card', 'apprenants.index', 'index-apprenant', 'admin/PkgApprenants/apprenants*', 31, 'PkgApprenants', 'menu:admin-formateur:suivi-pedagogique'),
            self::item('menu:admin-formateur:projets', 'Projets', 'fas fa-rocket', 'projets.index', 'index-projet', 'admin/PkgCreationProjet/projets*', 32, 'PkgCreationProjet', 'menu:admin-formateur:suivi-pedagogique'),
            self::item('menu:admin-formateur:realisations-projets', 'Réalisations Projets', 'fas fa-laptop', 'realisationProjets.index', 'index-realisationProjet', 'admin/PkgRealisationProjets/realisationProjets*', 33, 'PkgRealisationProjets', 'menu:admin-formateur:suivi-pedagogique'),
            self::item('menu:admin-formateur:realisations-competences', 'Réalisations Compétences', 'fas fa-award', 'realisationCompetences.index', 'index-realisationCompetence', 'admin/PkgApprentissage/realisationCompetences*', 34, 'PkgApprentissage', 'menu:admin-formateur:suivi-pedagogique'),
            self::item('menu:admin-formateur:realisations-modules', 'Réalisations Modules', 'fas fa-medal', 'realisationModules.index', 'index-realisationModule', 'admin/PkgApprentissage/realisationModules*', 35, 'PkgApprentissage', 'menu:admin-formateur:suivi-pedagogique'),

            self::item('menu:admin-formateur:widgets', 'Catalogue Widgets', 'fas fa-chart-bar', 'widgets.index', 'index-widget', 'admin/PkgWidgets/widgets*', 40, 'PkgWidgets'),
        ];
    }

    /**
     * Menu du Responsable de formation (pilotage pédagogique, formateurs, suivi macro et PV d'EFM — zéro RBAC/Gapp).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function responsableFormationMenu(): array
    {
        return [
            self::item('menu:responsable-formation:dashboard', 'Tableau de bord', 'fas fa-home', 'dashboard.index', 'index-widgetUtilisateur', 'admin/tableau-de-bord*', 10, 'PkgWidgets'),

            self::group('menu:responsable-formation:equipes-referentiel', 'Formateurs & Référentiel', 'fas fa-chalkboard-teacher', 'admin/PkgFormation*,admin/PkgCompetences*', 20, 'PkgFormation'),
            self::item('menu:responsable-formation:formateurs', 'Formateurs', 'fas fa-user-tie', 'formateurs.index', 'index-formateur', 'admin/PkgFormation/formateurs*', 21, 'PkgFormation', 'menu:responsable-formation:equipes-referentiel'),
            self::item('menu:responsable-formation:filieres', 'Filières', 'fas fa-sitemap', 'filieres.index', 'index-filiere', 'admin/PkgFormation/filieres*', 22, 'PkgFormation', 'menu:responsable-formation:equipes-referentiel'),
            self::item('menu:responsable-formation:modules', 'Modules', 'fas fa-book', 'modules.index', 'index-module', 'admin/PkgFormation/modules*', 23, 'PkgFormation', 'menu:responsable-formation:equipes-referentiel'),
            self::item('menu:responsable-formation:specialites', 'Spécialités', 'fas fa-tags', 'specialites.index', 'index-specialite', 'admin/PkgFormation/specialites*', 24, 'PkgFormation', 'menu:responsable-formation:equipes-referentiel'),
            self::item('menu:responsable-formation:annees-formation', 'Années de formation', 'fas fa-calendar', 'anneeFormations.index', 'index-anneeFormation', 'admin/PkgFormation/anneeFormations*', 25, 'PkgFormation', 'menu:responsable-formation:equipes-referentiel'),
            self::item('menu:responsable-formation:competences', 'Compétences', 'fas fa-award', 'competences.index', 'index-competence', 'admin/PkgCompetences/competences*', 26, 'PkgCompetences', 'menu:responsable-formation:equipes-referentiel'),
            self::item('menu:responsable-formation:uas', "Unités d'Apprentissage", 'fas fa-cubes', 'uniteApprentissages.index', 'index-uniteApprentissage', 'admin/PkgCompetences/uniteApprentissages*', 27, 'PkgCompetences', 'menu:responsable-formation:equipes-referentiel'),

            self::group('menu:responsable-formation:sessions', 'Planification & Sessions', 'fas fa-map-signs', 'admin/PkgSessions*', 30, 'PkgSessions'),
            self::item('menu:responsable-formation:sessions-formation', 'Sessions de formation', 'fas fa-map', 'sessionFormations.index', 'index-sessionFormation', 'admin/PkgSessions/sessionFormations*', 31, 'PkgSessions', 'menu:responsable-formation:sessions'),
            self::item('menu:responsable-formation:alignement-uas', 'Alignements UA', 'fas fa-sliders-h', 'alignementUas.index', 'index-alignementUa', 'admin/PkgSessions/alignementUas*', 32, 'PkgSessions', 'menu:responsable-formation:sessions'),
            self::item('menu:responsable-formation:livrable-sessions', 'Livrables Sessions', 'fas fa-file-alt', 'livrableSessions.index', 'index-livrableSession', 'admin/PkgSessions/livrableSessions*', 33, 'PkgSessions', 'menu:responsable-formation:sessions'),

            self::group('menu:responsable-formation:groupes-assiduite', 'Groupes & Assiduité', 'fas fa-users', 'admin/PkgApprenants*,admin/PkgAbsences*', 40, 'PkgApprenants'),
            self::item('menu:responsable-formation:groupes', 'Groupes', 'fas fa-users', 'groupes.index', 'index-groupe', 'admin/PkgApprenants/groupes*', 41, 'PkgApprenants', 'menu:responsable-formation:groupes-assiduite'),
            self::item('menu:responsable-formation:apprenants', 'Apprenants', 'fas fa-id-card', 'apprenants.index', 'index-apprenant', 'admin/PkgApprenants/apprenants*', 42, 'PkgApprenants', 'menu:responsable-formation:groupes-assiduite'),
            self::item('menu:responsable-formation:presences', 'Présences', 'fas fa-user-check', 'presences.index', 'index-presence', 'admin/PkgAbsences/presences*', 43, 'PkgAbsences', 'menu:responsable-formation:groupes-assiduite'),
            self::item('menu:responsable-formation:seances', 'Séances de formation', 'fas fa-calendar-check', 'seanceFormations.index', 'index-seanceFormation', 'admin/PkgAbsences/seanceFormations*', 44, 'PkgAbsences', 'menu:responsable-formation:groupes-assiduite'),
            self::item('menu:responsable-formation:emploi-temps', 'Emplois du temps', 'fas fa-calendar-alt', 'emploiTemps.index', 'index-emploiTemp', 'admin/PkgAbsences/emploiTemps*', 45, 'PkgAbsences', 'menu:responsable-formation:groupes-assiduite'),

            self::group('menu:responsable-formation:suivi-audit', "Suivi & Audit PV d'EFM", 'fas fa-chart-line', 'admin/PkgCreationProjet*,admin/PkgRealisationProjets*,admin/PkgRealisationTache*,admin/PkgApprentissage*,admin/PkgTableauBord*', 50, 'PkgTableauBord'),
            self::item('menu:responsable-formation:projets', 'Projets', 'fas fa-rocket', 'projets.index', 'index-projet', 'admin/PkgCreationProjet/projets*', 51, 'PkgCreationProjet', 'menu:responsable-formation:suivi-audit'),
            self::item('menu:responsable-formation:affectations', 'Affectations Projets', 'fas fa-tasks', 'affectationProjets.index', 'index-affectationProjet', 'admin/PkgRealisationProjets/affectationProjets*', 52, 'PkgRealisationProjets', 'menu:responsable-formation:suivi-audit'),
            self::item('menu:responsable-formation:realisations-projets', 'Réalisations Projets', 'fas fa-laptop', 'realisationProjets.index', 'index-realisationProjet', 'admin/PkgRealisationProjets/realisationProjets*', 53, 'PkgRealisationProjets', 'menu:responsable-formation:suivi-audit'),
            self::item('menu:responsable-formation:realisations-taches', 'Réalisations Tâches', 'fas fa-laptop-code', 'realisationTaches.index', 'index-realisationTache', 'admin/PkgRealisationTache/realisationTaches*', 54, 'PkgRealisationTache', 'menu:responsable-formation:suivi-audit'),
            self::item('menu:responsable-formation:realisations-modules', 'Réalisations Modules', 'fas fa-medal', 'realisationModules.index', 'index-realisationModule', 'admin/PkgApprentissage/realisationModules*', 55, 'PkgApprentissage', 'menu:responsable-formation:suivi-audit'),
            self::item('menu:responsable-formation:realisations-competences', 'Réalisations Compétences', 'fas fa-award', 'realisationCompetences.index', 'index-realisationCompetence', 'admin/PkgApprentissage/realisationCompetences*', 56, 'PkgApprentissage', 'menu:responsable-formation:suivi-audit'),
            self::item('menu:responsable-formation:suivi-accompagnements', "Suivis d'accompagnement", 'fas fa-hands-helping', 'suiviAccompagnements.index', 'index-suiviAccompagnement', 'admin/PkgTableauBord/suiviAccompagnements*', 57, 'PkgTableauBord', 'menu:responsable-formation:suivi-audit'),
            self::item('menu:responsable-formation:bordereaux', 'Bordereaux Officiels', 'fas fa-file-signature', 'bordereauxOfficiels.index', 'index-bordereauxOfficiel', 'admin/PkgTableauBord/bordereauxOfficiels*', 58, 'PkgTableauBord', 'menu:responsable-formation:suivi-audit'),

            self::item('menu:responsable-formation:mon-profil', 'Mon Profil', 'fas fa-user-circle', 'profiles.index', 'index-profile', 'admin/PkgAutorisation/profiles*', 60, 'PkgAutorisation', null, ['modal' => 'edit', 'id' => '{auth_profile_id}']),
        ];
    }

    /**
     * Menu de l'Évaluateur.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function evaluateurMenu(): array
    {
        return [
            self::item('menu:evaluateur:dashboard', 'Tableau de bord', 'fas fa-home', 'dashboard.index', 'index-widgetUtilisateur', 'admin/tableau-de-bord*', 10, 'PkgWidgets'),
            self::item('menu:evaluateur:realisations-projets', 'Réalisations Projets', 'fas fa-laptop', 'realisationProjets.index', 'index-realisationProjet', 'admin/PkgRealisationProjets/realisationProjets*', 20, 'PkgRealisationProjets'),
            self::item('menu:evaluateur:mon-profil', 'Mon Profil', 'fas fa-user-circle', 'profiles.index', 'index-profile', 'admin/PkgAutorisation/profiles*', 30, 'PkgAutorisation', null, ['modal' => 'edit', 'id' => '{auth_profile_id}']),
        ];
    }

    /**
     * Menu du Surveillant Général.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function surveillantGeneralMenu(): array
    {
        return [
            self::item('menu:surveillant-general:dashboard', 'Tableau de bord', 'fas fa-home', 'dashboard.index', 'index-widgetUtilisateur', 'admin/tableau-de-bord*', 10, 'PkgWidgets'),

            self::group('menu:surveillant-general:assiduite', 'Assiduité & Séances', 'fas fa-user-clock', 'admin/PkgAbsences*', 20, 'PkgAbsences'),
            self::item('menu:surveillant-general:presences', 'Présences', 'fas fa-user-check', 'presences.index', 'index-presence', 'admin/PkgAbsences/presences*', 21, 'PkgAbsences', 'menu:surveillant-general:assiduite'),
            self::item('menu:surveillant-general:seances', 'Séances de formation', 'fas fa-chalkboard-teacher', 'seanceFormations.index', 'index-seanceFormation', 'admin/PkgAbsences/seanceFormations*', 22, 'PkgAbsences', 'menu:surveillant-general:assiduite'),
            self::item('menu:surveillant-general:emploi-temps', 'Emplois du temps', 'fas fa-calendar-alt', 'emploiTemps.index', 'index-emploiTemp', 'admin/PkgAbsences/emploiTemps*', 23, 'PkgAbsences', 'menu:surveillant-general:assiduite'),

            self::group('menu:surveillant-general:apprenants-groupes', 'Apprenants & Groupes', 'fas fa-users', 'admin/PkgApprenants*,admin/PkgTableauBord*', 30, 'PkgApprenants'),
            self::item('menu:surveillant-general:apprenants', 'Apprenants', 'fas fa-id-card', 'apprenants.index', 'index-apprenant', 'admin/PkgApprenants/apprenants*', 31, 'PkgApprenants', 'menu:surveillant-general:apprenants-groupes'),
            self::item('menu:surveillant-general:groupes', 'Groupes', 'fas fa-users', 'groupes.index', 'index-groupe', 'admin/PkgApprenants/groupes*', 32, 'PkgApprenants', 'menu:surveillant-general:apprenants-groupes'),
            self::item('menu:surveillant-general:bordereaux', 'Bordereaux Officiels', 'fas fa-file-signature', 'bordereauxOfficiels.index', 'index-bordereauxOfficiel', 'admin/PkgTableauBord/bordereauxOfficiels*', 33, 'PkgTableauBord', 'menu:surveillant-general:apprenants-groupes'),
        ];
    }

    /**
     * Menu du Chercheur (Pilotage Pédagogique).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function chercheurMenu(): array
    {
        return [
            self::item('menu:chercheur:dashboard', 'Tableau de bord Recherche', 'fas fa-microscope', 'dashboard.index', 'index-widgetUtilisateur', 'admin/tableau-de-bord*', 10, 'PkgWidgets'),
            self::item('menu:chercheur:mon-profil', 'Mon Profil', 'fas fa-user-circle', 'profiles.index', 'index-profile', 'admin/PkgAutorisation/profiles*', 20, 'PkgAutorisation', null, ['modal' => 'edit', 'id' => '{auth_profile_id}']),
        ];
    }

    /**
     * Menu direct du rôle Gapp (VS Directives + tous les CRUDs YAML Gapp).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function gappMenu(): array
    {
        return [
            self::item('menu:gapp:dashboard', 'Tableau de bord', 'fas fa-home', 'dashboard.index', 'index-widgetUtilisateur', 'admin/tableau-de-bord*', 10, 'PkgWidgets'),
            self::item('menu:gapp:vs-directives', 'VS Directives', 'fas fa-code', 'vsDirectives.index', null, 'admin/PkgGapp/vs-directives*', 15, 'PkgGapp'),
            self::item('menu:gapp:gapp-packages', 'Packages Gapp', 'fas fa-box-open', 'gappPackages.index', 'index-gappPackage', 'admin/PkgGapp/gappPackages*', 20, 'PkgGapp'),
            self::item('menu:gapp:gapp-entities', 'Entités Gapp', 'fas fa-cubes', 'gappEntities.index', 'index-gappEntity', 'admin/PkgGapp/gappEntities*', 25, 'PkgGapp'),
            self::item('menu:gapp:gapp-attributes', 'Attributs', 'fas fa-columns', 'gappAttributes.index', 'index-gappAttribute', 'admin/PkgGapp/gappAttributes*', 28, 'PkgGapp'),
            self::item('menu:gapp:gapp-relations', 'Relations', 'fas fa-project-diagram', 'gappRelations.index', 'index-gappRelation', 'admin/PkgGapp/gappRelations*', 29, 'PkgGapp'),
            self::item('menu:gapp:gapp-applied-directives', 'Directives appliquées', 'fas fa-sliders-h', 'gappAppliedDirectives.index', 'index-gappAppliedDirective', 'admin/PkgGapp/gappAppliedDirectives*', 30, 'PkgGapp'),
            self::item('menu:gapp:gapp-mixins', 'Mixins Gapp', 'fas fa-layer-group', 'gappMixins.index', 'index-gappMixin', 'admin/PkgGapp/gappMixins*', 35, 'PkgGapp'),
            self::item('menu:gapp:catalogue-directives', 'Catalogue de Directives', 'fas fa-book-open', 'catalogueDirectives.index', 'index-catalogueDirective', 'admin/PkgGapp/catalogueDirectives*', 40, 'PkgGapp'),
            self::item('menu:gapp:fiche-ia-directives', 'Fiches IA Directives', 'fas fa-robot', 'ficheIaDirectives.index', 'index-ficheIaDirective', 'admin/PkgGapp/ficheIaDirectives*', 45, 'PkgGapp'),
            self::item('menu:gapp:mon-profil', 'Mon Profil', 'fas fa-user-circle', 'profiles.index', 'index-profile', 'admin/PkgAutorisation/profiles*', 60, 'PkgAutorisation', null, ['modal' => 'edit', 'id' => '{auth_profile_id}']),
        ];
    }

    /**
     * Construit le menu complet pour `admin` ou `root` depuis `sys_modules` et les routes index existantes.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function buildFullAdminMenu(string $roleName): array
    {
        $entries = [
            self::item(
                "menu:{$roleName}:dashboard",
                'Tableau de bord',
                'fas fa-home',
                'dashboard.index',
                'index-widgetUtilisateur',
                'admin/tableau-de-bord*',
                10,
                'PkgWidgets'
            ),
        ];

        $discoveredByModule = self::discoverModuleIndexEntries();
        $moduleOrder = self::resolveModuleOrder($discoveredByModule);
        $ordre = 20;

        foreach ($moduleOrder as $moduleSlug => $moduleInfo) {
            if ($moduleSlug === 'PkgBlog') {
                continue;
            }

            $routes = $discoveredByModule[$moduleSlug] ?? [];
            if (empty($routes)) {
                continue;
            }

            $groupRef = "menu:{$roleName}:group:" . Str::slug($moduleSlug);
            $entries[] = self::group(
                $groupRef,
                $moduleInfo['label'],
                $moduleInfo['icon'],
                "admin/{$moduleSlug}*",
                $ordre,
                $moduleSlug
            );

            $childOrdre = $ordre + 1;
            if ($moduleSlug === 'PkgGapp' && $roleName === 'root') {
                $entries[] = self::item(
                    "menu:{$roleName}:vs-directives",
                    'VS Directives',
                    'fas fa-code',
                    'vsDirectives.index',
                    null,
                    'admin/PkgGapp/vs-directives*',
                    $childOrdre++,
                    $moduleSlug,
                    $groupRef
                );
            }
            foreach ($routes as $routeEntry) {
                $entries[] = self::item(
                    "menu:{$roleName}:" . Str::slug($routeEntry['route_name']),
                    $routeEntry['label'],
                    $routeEntry['icon'],
                    $routeEntry['route_name'],
                    $routeEntry['permission_name'],
                    $routeEntry['url_pattern'],
                    $childOrdre++,
                    $moduleSlug,
                    $groupRef
                );

                if ($moduleSlug === 'PkgAutorisation' && $routeEntry['route_name'] === 'roles.index') {
                    $entries[] = self::item(
                        "menu:{$roleName}:roles-permissions-matrix",
                        'Droits par acteur',
                        'fas fa-shield-alt',
                        'roles.permissionsMatrix',
                        'edit-role',
                        'admin/PkgAutorisation/roles/permissions-matrix*',
                        $childOrdre++,
                        $moduleSlug,
                        $groupRef
                    );
                }
            }

            $ordre += 100;
        }

        return $entries;
    }

    /**
     * Découvre dynamiquement les routes `*.index` des modules `/admin/<Module>/<resource>`
     * en incluant explicitement `menuItems.index` (`Core`) et `widgets.index` (`PkgWidgets`).
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function discoverModuleIndexEntries(): array
    {
        $byModule = [];
        $seenRoutes = [];

        foreach (app('router')->getRoutes() as $route) {
            $name = $route->getName();
            if (!is_string($name) || !str_ends_with($name, '.index') || $name === 'vsDirectives.index') {
                continue;
            }

            $uri = ltrim((string) $route->uri(), '/');
            if (!preg_match('#^admin/([^/]+)/([^/]+)$#', $uri, $matches)) {
                continue;
            }

            $moduleSlug = $matches[1];
            $resourceSlug = $matches[2];
            $action = $route->getActionName();
            if (!is_string($action) || !str_contains($action, '@')) {
                continue;
            }

            [$controllerClass] = explode('@', $action, 2);
            if (!self::isFullCrudController($controllerClass)) {
                continue;
            }
            $entitySlug = self::extractEntitySlug($action, $resourceSlug);
            $permissionName = 'index-' . $entitySlug;

            $labelKey = "{$moduleSlug}::{$entitySlug}.plural";
            $label = Lang::has($labelKey)
                ? (string) __($labelKey)
                : ucfirst($entitySlug);

            $byModule[$moduleSlug][] = [
                'sys_module_slug' => $moduleSlug,
                'route_name' => $name,
                'permission_name' => $permissionName,
                'url_pattern' => "{$uri}*",
                'label' => $label,
                'icon' => self::guessIcon($entitySlug),
                'entity_slug' => $entitySlug,
            ];
            $seenRoutes[$name] = true;
        }

        // Garantir la présence explicite de `menuItems.index` (Core) et `widgets.index` (PkgWidgets)
        if (!isset($seenRoutes['menuItems.index'])) {
            $byModule['Core'][] = [
                'sys_module_slug' => 'Core',
                'route_name' => 'menuItems.index',
                'permission_name' => 'index-menuItem',
                'url_pattern' => 'admin/Core/menuItems*',
                'label' => Lang::has('Core::menuItem.plural') ? (string) __('Core::menuItem.plural') : 'Menus par rôle',
                'icon' => 'fas fa-bars',
                'entity_slug' => 'menuItem',
            ];
        }

        if (!isset($seenRoutes['widgets.index'])) {
            $byModule['PkgWidgets'][] = [
                'sys_module_slug' => 'PkgWidgets',
                'route_name' => 'widgets.index',
                'permission_name' => 'index-widget',
                'url_pattern' => 'admin/PkgWidgets/widgets*',
                'label' => Lang::has('PkgWidgets::widget.plural') ? (string) __('PkgWidgets::widget.plural') : 'Widgets',
                'icon' => 'fas fa-chart-bar',
                'entity_slug' => 'widget',
            ];
        }

        return $byModule;
    }

    /**
     * Indique si le contrôleur déclaré sur la route correspond à un CRUD complet Gapp (`full_crud`).
     */
    public static function isFullCrudController(string $controllerClass): bool
    {
        return $controllerClass !== ''
            && class_exists($controllerClass)
            && defined("{$controllerClass}::GAPP_GENERATION_MODE")
            && constant("{$controllerClass}::GAPP_GENERATION_MODE") === 'full_crud';
    }

    /**
     * Indique si une route est autorisée comme entrée auto-découverte dans le menu `root` / `admin`.
     */
    public static function isAllowedInFullAdminMenu(?string $routeName, string $roleName): bool
    {
        if (empty($routeName)) {
            return true;
        }

        if ($roleName === 'root' && $routeName === 'vsDirectives.index') {
            return true;
        }

        if ($routeName === 'roles.permissionsMatrix') {
            return true;
        }

        $route = app('router')->getRoutes()->getByName($routeName);
        if (!$route) {
            return false;
        }

        $uri = ltrim((string) $route->uri(), '/');
        if (preg_match('#^admin/([^/]+)/#', $uri, $matches) && $matches[1] === 'PkgBlog') {
            return false;
        }

        $action = $route->getActionName();
        if (!is_string($action) || !str_contains($action, '@')) {
            return false;
        }

        [$controllerClass] = explode('@', $action, 2);

        return self::isFullCrudController($controllerClass);
    }

    /**
     * Retourne les modules découverts ordonnés selon `PACKAGE_ORDER` (puis `sys_modules.ordre`).
     *
     * @param array<string, array<int, array<string, mixed>>> $discoveredByModule
     * @return array<string, array{label: string, icon: string}>
     */
    public static function orderDiscoveredModules(array $discoveredByModule): array
    {
        return self::resolveModuleOrder($discoveredByModule);
    }

    /**
     * @param array<string, array<int, array<string, mixed>>> $discoveredByModule
     * @return array<string, array{label: string, icon: string}>
     */
    protected static function resolveModuleOrder(array $discoveredByModule): array
    {
        $ordered = [];
        $fallbackOrdre = [];

        if (self::hasSysModulesTable()) {
            $sysModules = SysModule::query()->orderBy('ordre')->orderBy('id')->get();
            foreach ($sysModules as $sysModule) {
                $slug = (string) $sysModule->slug;
                if ($slug === '') {
                    continue;
                }
                $fallbackOrdre[$slug] = (int) ($sysModule->ordre ?? 999);
                $ordered[$slug] = [
                    'label' => self::resolveModuleLabel($slug, $sysModule->name),
                    'icon' => self::resolveModuleIcon($slug),
                ];
            }
        }

        foreach (array_keys($discoveredByModule) as $slug) {
            if (!isset($ordered[$slug])) {
                $ordered[$slug] = [
                    'label' => self::resolveModuleLabel($slug),
                    'icon' => self::resolveModuleIcon($slug),
                ];
            }
        }

        uksort($ordered, static function (string $a, string $b) use ($fallbackOrdre): int {
            $rankA = self::PACKAGE_ORDER[$a] ?? (1000 + ($fallbackOrdre[$a] ?? 999));
            $rankB = self::PACKAGE_ORDER[$b] ?? (1000 + ($fallbackOrdre[$b] ?? 999));

            return $rankA <=> $rankB ?: strcmp($a, $b);
        });

        return $ordered;
    }

    protected static function resolveModuleLabel(string $moduleSlug, ?string $fallbackName = null): string
    {
        $key = "{$moduleSlug}::{$moduleSlug}.name";
        if (Lang::has($key)) {
            return (string) __($key);
        }

        return $fallbackName ?: $moduleSlug;
    }

    protected static function resolveModuleIcon(string $moduleSlug): string
    {
        $key = "{$moduleSlug}::{$moduleSlug}.icon";
        if (Lang::has($key)) {
            $icon = trim((string) __($key));
            if ($icon !== '') {
                return str_starts_with($icon, 'fa') && !str_contains($icon, ' ') ? "fas {$icon}" : $icon;
            }
        }

        return 'fas fa-folder';
    }

    protected static function extractEntitySlug(string $actionName, string $resourceSlug): string
    {
        if (str_contains($actionName, '@')) {
            [$controllerClass] = explode('@', $actionName, 2);
            $base = class_basename($controllerClass);
            $stripped = preg_replace('/Controller$/', '', $base);
            if (is_string($stripped) && $stripped !== '') {
                return Str::camel($stripped);
            }
        }

        return Str::singular(Str::camel($resourceSlug));
    }

    protected static function guessIcon(string $entitySlug): string
    {
        return match ($entitySlug) {
            'menuItem' => 'fas fa-bars',
            'widget', 'widgetUtilisateur' => 'fas fa-chart-bar',
            'user' => 'fas fa-user',
            'role' => 'fas fa-id-badge',
            'permission' => 'fas fa-lock-open',
            'sysModule' => 'fas fa-box',
            'sysController' => 'fas fa-server',
            'sysModel' => 'fas fa-cubes',
            'sysColor' => 'fas fa-palette',
            'feature' => 'fas fa-plug',
            'featureDomain' => 'fas fa-th-large',
            'userModelFilter' => 'fas fa-filter',
            'projet' => 'fas fa-rocket',
            'realisationProjet' => 'fas fa-laptop',
            'realisationTache' => 'fas fa-laptop-code',
            'apprenant' => 'fas fa-id-card',
            'groupe' => 'fas fa-users',
            'formateur' => 'fas fa-user-tie',
            'presence' => 'fas fa-user-check',
            'seanceFormation' => 'fas fa-chalkboard-teacher',
            'emploiTemp' => 'fas fa-calendar-alt',
            'gappPackage' => 'fas fa-box-open',
            'gappEntity' => 'fas fa-cubes',
            'gappAttribute' => 'fas fa-columns',
            'gappRelation' => 'fas fa-project-diagram',
            'gappAppliedDirective' => 'fas fa-sliders-h',
            'gappMixin' => 'fas fa-layer-group',
            'catalogueDirective' => 'fas fa-book-open',
            'ficheIaDirective' => 'fas fa-robot',
            default => 'fas fa-circle',
        };
    }

    protected static function hasSysModulesTable(): bool
    {
        try {
            return Schema::hasTable('sys_modules');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @param array<string, mixed>|null $routeParams
     * @return array<string, mixed>
     */
    protected static function item(
        string $reference,
        string $label,
        string $icon,
        ?string $routeName,
        ?string $permissionName,
        ?string $urlPattern,
        int $ordre,
        ?string $sysModuleSlug = null,
        ?string $parentReference = null,
        ?array $routeParams = null
    ): array {
        return [
            'reference' => $reference,
            'parent_reference' => $parentReference,
            'sys_module_slug' => $sysModuleSlug,
            'label' => $label,
            'icon' => $icon,
            'route_name' => $routeName,
            'route_params' => $routeParams,
            'url_pattern' => $urlPattern,
            'permission_name' => $permissionName,
            'ordre' => $ordre,
            'is_active' => true,
            'is_custom' => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function group(
        string $reference,
        string $label,
        string $icon,
        ?string $urlPattern,
        int $ordre,
        ?string $sysModuleSlug = null
    ): array {
        return self::item(
            $reference,
            $label,
            $icon,
            null,
            null,
            $urlPattern,
            $ordre,
            $sysModuleSlug
        );
    }
}
