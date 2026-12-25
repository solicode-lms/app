# `PkgTableauBord` — Contexte IA

## 1. Mission & Périmètre
Centralise les métriques d'apprentissage, le suivi d'accompagnement et la traçabilité officielle :
1. Les **9 indicateurs décisionnels** de pilotage pédagogique.
2. Le suivi d'**accompagnement** via le CRUD V3 **`SuiviAccompagnement`** (et alias legacy `Remediation`) sur la table **`suivi_accompagnements`**.
3. Les **bordereaux officiels** OFPPT (`BordereauxOfficiel`) et les logs d'activité (`LogActiviteFormateur`).

## 2. Entités & Liens Inter-Packages
- **`BordereauxOfficiel`** (`bordereaux_officiels`) : Lié à `AnneeFormation`, `Filiere`, `Module` *(PkgFormation)*.
- **`SuiviAccompagnement`** (`suivi_accompagnements`, CRUD V3) : Lié à `RealisationTache` *(PkgRealisationTache)* et `Formateur` *(PkgFormation)* ; porte `type_remediation` (liste canonique `getTypesValides()`), `est_traite` (bool), `traite_le` (datetime), `diagnostic`, `constat_accompagnement`, et `est_resolu` synchronisé automatiquement avec `est_traite`.
- **`Remediation`** (`suivi_accompagnements`, alias historique) : Conservé pour compatibilité des traits existants.
- **`LogActiviteFormateur`** (`log_activite_formateurs`) : Lié à `Formateur` *(PkgFormation)*, `User` *(PkgAutorisation)*.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md) pour `SuiviAccompagnement`, [cadre-gapp-crud-v1](../cadres/gapp-crud-v1/cadre-gapp-crud-v1.md) pour les autres entités historiques. Les `9` vues de détail `indicateurs/*.blade.php` utilisent **`layouts.admin-v3`** avec mode anonymisé `chercheur`.
- **Matrice d'accès `SuiviAccompagnement` (`SuiviAccompagnementPolicy` enregistrée dans `PkgTableauBordServiceProvider` + garde dans `SuiviAccompagnementService`) :**
  - `formateur` : lecture et écriture uniquement sur ses propres suivis (`formateur_id` forcé en écriture).
  - `admin` : lecture seule globale (`index`, `show`, `getData`) ; toute écriture lève `AuthorizationException` / `403`.
  - `root` : lecture globale.
  - `admin-formateur` : non concerné (refusé).
- **Synchronisation & vues custom (`SuiviAccompagnement`) :** `est_traite = true` ➔ `est_resolu = true` et `traite_le = now()` si vide ; `est_traite = false` ➔ `est_resolu = false` et `traite_le = null`. Colonnes enrichies via `serializeItem()` sans N+1 (`apprenant_tache.blade.php`, `suivi_notes.blade.php`) et `<select>` typé dans `custom/_fields.blade.php`.
- **Traits Widgets (`< 300` lignes) :** `LogActiviteFormateurService::LogActiviteFormateurWidgetChargeTrait` (`IND-103`) et `RemediationService::RemediationWidgetInterventionTrait` (`IND-105`, aligné sur `suivi_accompagnements`, `est_traite` et `BESOIN_AIDE`).
- **Intégration :** `IndicateurDetailController` contrôle l'accès dynamiquement via `AbstractWidget::canAccessDetail($user)` (`role_widget` en BDD), délègue aux `*Widget*Trait` des services métiers responsables et retourne vers `widgetUtilisateurs.index`.
- **Hors-cadre propre au package :** Référentiel des 9 indicateurs ➔ [resources/referentiel-9-indicateurs.md](./resources/referentiel-9-indicateurs.md).

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
