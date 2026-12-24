# `PkgTableauBord` — Contexte IA

## 1. Mission & Périmètre
Centralise les métriques d'apprentissage, le suivi d'accompagnement et la traçabilité officielle :
1. Les **9 indicateurs décisionnels** de pilotage pédagogique.
2. Le suivi d'**accompagnement** (`Remediation` sur table **`suivi_accompagnements`**).
3. Les **bordereaux officiels** OFPPT (`BordereauxOfficiel`) et les logs d'activité (`LogActiviteFormateur`).

## 2. Entités & Liens Inter-Packages
- **`BordereauxOfficiel`** (`bordereaux_officiels`) : Lié à `AnneeFormation`, `Filiere`, `Module` *(PkgFormation)*.
- **`Remediation`** (`suivi_accompagnements`, ex-`remediations`) : Liée à `RealisationTache` *(PkgRealisationTache)* et `Formateur` *(PkgFormation)* ; porte `est_traite` (bool), `traite_le` (datetime), `constat_accompagnement` (text), et conserve `est_resolu` synchronisé pour compatibilité `BaseRemediation`.
- **`LogActiviteFormateur`** (`log_activite_formateurs`) : Lié à `Formateur` *(PkgFormation)*, `User` *(PkgAutorisation)*.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v1](../cadres/gapp-crud-v1/cadre-gapp-crud-v1.md) ; les `9` vues de détail `indicateurs/*.blade.php` utilisent **`layouts.admin-v3`** (AdminLTE 3) avec mode anonymisé `chercheur`. Les tableaux de bord V2 par rôle sont supprimés au profit de `PkgWidgets`.
- **Traits Widgets (`< 300` lignes) :** `LogActiviteFormateurService::LogActiviteFormateurWidgetChargeTrait` (`IND-103`) et `RemediationService::RemediationWidgetInterventionTrait` (`IND-105`, aligné sur `suivi_accompagnements`, `est_traite` et `BESOIN_AIDE`).
- **Intégration :** `IndicateurDetailController` contrôle l'accès dynamiquement via `AbstractWidget::canAccessDetail($user)` (`role_widget` en BDD), délègue aux `*Widget*Trait` des services métiers responsables et retourne vers `widgetUtilisateurs.index`.
- **Hors-cadre propre au package :** Référentiel des 9 indicateurs ➔ [resources/referentiel-9-indicateurs.md](./resources/referentiel-9-indicateurs.md).

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
