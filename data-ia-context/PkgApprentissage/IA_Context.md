# `PkgApprentissage` — Contexte IA

## 1. Mission & Périmètre
Moteur de calcul et d'alignement de la progression pédagogique APC sur 5 paliers :
1. Modules (`RealisationModule`), Compétences (`RealisationCompetence`), Chapitres (`RealisationChapitre`).
2. Unités d'Apprentissage (`RealisationUa`, `RealisationUaProjet`, `RealisationUaPrototype`).
3. Micro-compétences (`RealisationMicroCompetence`) et états harmonisés (`EtatRealisation...`).

## 2. Qualification Gapp V3 (`generationMode`)
- **`full_crud` V3 ActiveUI (`3`) :** `RealisationModule`, `RealisationCompetence`, `RealisationMicroCompetence`.
- **`embedded_crud` V3 ActiveUI (`4`) :** `RealisationUa`, `RealisationChapitre`, `RealisationUaProjet`, `RealisationUaPrototype` (onglets `EditHasMany` sous `RealisationModule` / `RealisationUa` / `RealisationTache`).
- **`business_only` (`5`) :** `EtatRealisationModule`, `EtatRealisationCompetence`, `EtatRealisationMicroCompetence`, `EtatRealisationUa`, `EtatRealisationChapitre` (couche métier + Seeders conservés sans CRUD HTTP).

## 3. Cadre & Mécanismes Réutilisables (`< 300` lignes par fichier)
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) (`Base3Service`, stateless sans `ViewStateService`).
- **Traits `RealisationModule` :** `RealisationModuleScopeTrait` (isolation `apprenant`, filtre formateur par projets mobilisés, `exportQuery()`, `serializeItem()`) et `RealisationModuleProgressionTrait` (agrégation et états).
- **Traits `RealisationUa` :** `RealisationUaLifecycleTrait`, `RealisationUaProgressionTrait` (pondérations chapitres/prototypes/projets, imitation UA) et `RealisationUaEvaluationFilterTrait` (partagé entre `RealisationUaProjetService` et `RealisationUaPrototypeService`).
- **Trait Widget (`IND-107`) :** `RealisationMicroCompetenceWidgetCouvertureTrait`.
- **Observers & `JobManager` :** recalculs asynchrones en cascade sur `RealisationChapitre`, `RealisationUaPrototype` (recopie auto `0.25` vers Projet) et `RealisationUaProjet` -> [job-manager-polling.md](../resources/job-manager-polling.md).

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- Interfaces & paramétrage ActiveUI : [ui-et-parametrage.md](./ui-et-parametrage.md)
