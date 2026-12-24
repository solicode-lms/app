# `PkgApprentissage` — Contexte IA

## 1. Mission & Périmètre
Moteur de calcul et d'alignement de la progression pédagogique APC sur 5 paliers :
1. Modules (`RealisationModule`), Compétences (`RealisationCompetence`), Chapitres (`RealisationChapitre`).
2. Unités d'Apprentissage (`RealisationUa`, `RealisationUaProjet`, `RealisationUaPrototype`).
3. Micro-compétences (`RealisationMicroCompetence`) et états harmonisés (`EtatRealisation...`).

## 2. Entités & Liens Inter-Packages
- **`RealisationModule`**, **`RealisationCompetence`**, **`RealisationChapitre`**, **`RealisationUa`**, **`RealisationUaProjet`**, **`RealisationUaPrototype`**, **`RealisationMicroCompetence`** (liées à `PkgFormation::Module`, `PkgCompetences`, `PkgApprenants::Apprenant`, `PkgRealisationTache`).

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md).
- **Traits Widgets (`< 300` lignes) :** `RealisationMicroCompetenceService::RealisationMicroCompetenceWidgetCouvertureTrait` (`IND-107`, couverture des micro-compétences sans fallback fictif).
- **Hors-cadre transverse utilisé :** Recalculs lourds en cascade des progressions de promotion via Observer + `JobManager` ➔ [job-manager-polling.md](../resources/job-manager-polling.md).
- **Isolation Apprenant (`RealisationModuleService` & `RealisationModuleController`) :** `resolveScopedApprenantId()` + surcharge de `allQuery()`, `count()`, `index()` et `show()` verrouillent l'accès au seul `apprenant_id` de l'utilisateur connecté lorsque le rôle UI actif est `apprenant`.

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
