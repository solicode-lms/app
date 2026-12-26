# `PkgTableauBord` — Contexte IA

## 1. Mission & Périmètre
Centralise les métriques d'apprentissage, le suivi d'accompagnement et la traçabilité officielle (`100 %` V3 `ActiveUI`, sans reliquat legacy `Remediation`) :
1. Les **9 indicateurs décisionnels** de pilotage pédagogique (`IND-101`..`IND-109`).
2. Le suivi d'**accompagnement** via le CRUD V3 **`SuiviAccompagnement`** sur la table **`suivi_accompagnements`**.
3. Les **bordereaux officiels** OFPPT (`BordereauxOfficiel`, CRUD V3) et les logs d'activité (`LogActiviteFormateur`, `business_only` V3).

## 2. Entités & Liens Inter-Packages
- **`BordereauxOfficiel`** (`bordereaux_officiels`, `full_crud` V3 `ActiveUI`) : Lié à `AnneeFormation`, `Module` *(PkgFormation)*, `Groupe` *(PkgApprenants)* et `User` *(PkgAutorisation)* ; constantes `STATUT_VALIDE`, `STATUT_DIVERGENCE`, `STATUT_EN_COURS` et `generateReference()`.
- **`SuiviAccompagnement`** (`suivi_accompagnements`, `full_crud` V3 `ActiveUI`) : Lié à `RealisationTache` *(PkgRealisationTache)* et `Formateur` *(PkgFormation)* ; porte `type_remediation` (`getTypesValides()`), `est_traite` (bool), `traite_le` (datetime), `diagnostic`, `constat_accompagnement`, `est_resolu` synchronisé avec `est_traite`, et porte le trait **`SuiviAccompagnementWidgetInterventionTrait`** (`IND-105`).
- **`LogActiviteFormateur`** (`log_activite_formateurs`, `business_only` V3) : Lié à `Formateur` *(PkgFormation)* ; couche métier uniquement (`Model`, `BaseLogActiviteFormateurService` sur `Base3Service`, `LogActiviteFormateurService` avec **`LogActiviteFormateurWidgetChargeTrait`** `IND-103`, et contrôleur dédié `ActiviteFormateurController`).

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md) (`0` modèle V1, alias `Remediation` supprimé). Les `9` vues de détail `indicateurs/*.blade.php` utilisent le layout dédié avec mode anonymisé `chercheur`.
- **Matrice d'accès `SuiviAccompagnement` (`SuiviAccompagnementPolicy` + garde dans `SuiviAccompagnementService`) :**
  - `formateur` : lecture et écriture uniquement sur ses propres suivis (`formateur_id` forcé en écriture).
  - `admin` / `root` : lecture globale (`index`, `show`, `getData`) ; toute écriture lève `AuthorizationException` / `403`.
  - `admin-formateur` : non concerné (refusé).
- **Traits Widgets (`< 300` lignes) :** `LogActiviteFormateurService::LogActiviteFormateurWidgetChargeTrait` (`IND-103`) et `SuiviAccompagnementService::SuiviAccompagnementWidgetInterventionTrait` (`IND-105`, table `suivi_accompagnements`, `est_traite` et `BESOIN_AIDE`).
- **Intégration :** `IndicateurDetailController` contrôle l'accès via `AbstractWidget::canAccessDetail($user)`, délègue aux `*Widget*Trait` et retourne vers `widgetUtilisateurs.index`.
- **Hors-cadre propre au package :** Référentiel des 9 indicateurs ➔ [resources/referentiel-9-indicateurs.md](./resources/referentiel-9-indicateurs.md).

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
