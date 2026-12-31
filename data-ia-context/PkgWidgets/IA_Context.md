# `PkgWidgets` — Contexte IA

## 1. Mission & Périmètre
Gère le catalogue des widgets (`Widget`) et les tableaux de bord personnalisés (`WidgetUtilisateur`) en mode **100 % V3** (« 1 Widget = 1 Classe PHP »). **Couche strictement UI** : tout calcul statistique réutilisable vit dans **`PkgStatistiques`** (`StatEngine`, `StatVersionResolver`, `Services/Providers/`).

## 2. Architecture Uniforme des 5 Acteurs (`4 KPI` + `2–7` Widgets sans doublon)
- **`Formateur` (`4 KPI` + `7` Widgets) :** `EngagementKpiWidget`, `EncadrementKpiWidget`, `ValidationKpiWidget`, `BlocagePedagogiqueKpiWidget` (`AbstractStatKpiWidget`) + `ActiviteGroupeSeanceWidget`, `AbsentsJourWidget`, `EncadrementTacheEnCoursWidget`, `LiveCodingTutorielWidget`, `TachesAEvaluerWidget`, `RemediationBlocageWidget`, `GroupesSuiviSessionsWidget`.
- **`Apprenant` (`4 KPI` + `4` Widgets) :** `ApprenantEngagementKpiWidget`, `ApprenantLiveCodingKpiWidget`, `ApprenantProgressionKpiWidget`, `ApprenantAideValidationKpiWidget` + `TachesEnCoursWidget`, `RemediationBlocageWidget`, `LiveCodingTutorielWidget`, `AbsentsJourWidget`.
- **`Coordinateur Pédagogique` (`coordinateur-pedagogique`, ex-`admin-formateur`, `0` suivi apprenant) (`4 KPI` + `3` Widgets) :** `CoordSessionsValidationKpiWidget`, `CoordTutosValidationKpiWidget`, `CoordRemarquesDiscussionsKpiWidget`, `CoordQualiteUaKpiWidget` + `GroupesSuiviSessionsWidget`, `RemarquesReferentielWidget` (W-10 : remarques `Session`/`UA`/`Tuto`), `UaNonAligneeWidget`.
- **`Responsable de Formation` (Vue Centre, `0` gestion de groupe ni tutoriels) (`4 KPI` + `4` Widgets) :** `RespCouvertureUaKpiWidget`, `RespActiviteCentreKpiWidget`, `RespAuditHorsIaKpiWidget`, `RespPvEfmCompletudeKpiWidget` + `RespCouvertureUaWidget` (`W-16`), `ActiviteGroupeSeanceWidget` (synthèse centre), `RespAuditHorsIaWidget` (`W-17`), `RespPvEfmControleWidget` (`W-18`).
- **`Surveillant Général` (Assiduité pure) (`4 KPI` + `2` Widgets) :** `SurveillantAbsentsKpiWidget`, `SurveillantNonValidesKpiWidget`, `SurveillantSeancesKpiWidget`, `SurveillantTauxAssiduiteKpiWidget` + `AbsentsJourWidget`, `SeancesNonFermeesWidget` *(réservé exclusivement au Surveillant Général)*.
- **`Chercheur` :** `11` widgets analytiques `Widgets/Recherche/*` (`IND-100..108`).

## 3. Mécanismes Clés
- **Mode `Affichage automatique` (`auto_mode`) & Clic KPI Lazy-Load :** 3e bouton `fa-magic` dans `_display_mode_controls.blade.php`. À `0` action (`hasActionsToDo() === false`), le serveur ne génère pas le HTML initial (`auto_hidden = true`). Un clic sur le KPI associé appelle `GET widgetUtilisateurs/render/{widget}?force_show=1` (`renderSingleWidget`) pour charger et afficher le widget à la demande.
- **Fraîcheur globale & Actualisation :** barre d'en-tête `_index.blade.php` affichant `Mis à jour le JJ/MM/AAAA à HH:MM` (`StatEngine::getOldestComputedAt()`) + bouton global `Actualiser` (`POST widgetUtilisateurs/refresh-stats`).
- **Invalidation Gapp-Native (`getRefreshVersionHash`) :** utilise `StatVersionResolver` (`BaseModel::$statInvalidationDomains` + `DB::afterCommit()` + `EntityLifecycleEvent`) au lieu de scanner les tables en global.
- **Autorisations CRUD & Temps de séances :** toutes les actions UI passent par `WidgetActionAuthorizer` ; toutes les durées (`sans_tache_minutes`, `wait_minutes`, `> 48h`) passent par `SessionTimeCalculatorService` (zéro heure de nuit / pause / week-end).
- **Workflow propre :** `EN_REMEDIATION` supprimé au profit de `BESOIN_AIDE`, et `10` widgets obsolètes retirés du catalogue (`ProjetsActifsFormateurWidget`, `EncadrementTacheKpiWidget`, etc.).

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- Tableau de bord & endpoints V3 : [ui-et-parametrage.md](./ui-et-parametrage.md)
- Moteur statistique : [PkgStatistiques/IA_Context.md](../PkgStatistiques/IA_Context.md)
