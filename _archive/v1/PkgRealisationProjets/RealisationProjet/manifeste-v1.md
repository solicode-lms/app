# Manifeste d'Archive V1 : `PkgRealisationProjets / RealisationProjet`

- **Date d'archivage :** `2026-12-23 16:40`
- **Entité cible :** `modules/PkgRealisationProjets/Models/RealisationProjet.php`
- **Archive :** `_archive/v1/PkgRealisationProjets/RealisationProjet/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant, Observer & Traits :**
  - `Models/RealisationProjet.php` (`$with = ['affectationProjet', 'apprenant', 'etatsRealisationProjet']`, `__toString()`, `casts()`, scope global `apprenant_actif`, `calculerNoteAvecEchelle()`, `generateReference()`).
  - `Observers/RealisationProjetObserver.php` (`deleting()` déclenchant `deletedObserverJob` via `JobManager`).
  - `Services/RealisationProjetService.php` (`8` traits, `$index_with_relations` incluant `affectationProjet.projet.livrables` et `livrablesRealisations`, `defaultSort` par `note_cache desc`).
  - `Services/Traits/RealisationProjet/RealisationProjetActionsTrait.php` (`notifierApprenant`, `mettreAJourEtatDepuisRealisationTaches`, `syncApprenantsAvecRealisationProjets`, `syncRealisationUaAndCompetenceBridges`, `removeMobilisationFromProjectRealisations`).
  - `Services/Traits/RealisationProjet/RealisationProjetCalculTrait.php` (`mettreAJourProgressionDepuisEtatDesTaches`, `calculerNoteEtBaremeDepuisTaches`, `mettreAJourDatePremiereSoumission`, `calculerTempsAmorcageMinutes`, `mettreAJourGatingPrototype`, `determinerStatutGating`).
  - `Services/Traits/RealisationProjet/RealisationProjetCrudTrait.php` (`beforeCreateRules`, `afterCreateRules`, `genererRealisationTaches`, `beforeUpdateRules`).
  - `Services/Traits/RealisationProjet/RealisationProjetGetterTrait.php` (`initFieldsFilterable()` avec `ViewState`/`SessionState`, `paginate()` avec `withScope`, `formateur_id` et `scope_groupe_apprenant_id`).
  - `Services/Traits/RealisationProjet/RealisationProjetJobTrait.php` (`deletedObserverJob`).
  - `Services/Traits/RealisationProjet/RealisationProjetWidgetAmorcageTrait.php` (KPI et détail `IND-100`).
  - `Services/Traits/RealisationProjet/RealisationProjetWidgetGatingTrait.php` (KPI et détail `IND-101`).
  - `Services/Traits/RealisationProjet/RealisationProjetWidgetTrvsTrait.php` (KPI et détail `IND-106`).
  - `Controllers/RealisationProjetController.php` (`index()` avec `viewState`, `sessionState`, `formateur_id` et `scope_groupe_apprenant_id`).
  - `Routes/RealisationProjetRoute.php` (archivé pour référence V1 ; pas de fichier `RealisationProjetRoute.custom.php`).
- **Traductions sans lock V1 :**
  - `resources/lang/fr/realisationProjet.php` (libellés français + clés `avancement_projet`, `livrables`, `note_cache`, `bareme_cache`, `progression_execution_cache`, `progression_validation_cache`).
- **Vues `custom/` & Sidebar :**
  - `resources/views/realisationProjet/custom/_index.blade.php` (`<x-guide-aide-button />` si `!($isMany ?? false)`).
  - `resources/views/realisationProjet/custom/create.blade.php`, `edit.blade.php`, `index.blade.php`, `show.blade.php`, `_edit.blade.php`, `_fields.blade.php`, `_show.blade.php`, `_table.blade.php` (stubs `@extends` V1).
  - `resources/views/realisationProjet/custom/fields/affectationProjet.blade.php`.
  - `resources/views/realisationProjet/custom/fields/livrablesRealisations.blade.php` (livrables soumis, manquants et bouton VS Code `.dev`).
  - `resources/views/realisationProjet/custom/fields/note_cache.blade.php`.
  - `resources/views/realisationProjet/custom/fields/progression_validation_cache.blade.php`.
  - `resources/views/realisationProjet/custom/showFields/affectationProjet.blade.php` (carte détaillée travail à faire, critères, ressources, deadline).
  - `resources/views/layouts/_sidebar.blade.php` (déjà marqué `{{-- Gapp v3 --}}`, archivé avant `-i`).
- **Fichiers `Base/` / Classes enfants vides exclus :**
  - `BaseRealisationProjet*`, `RealisationProjetRequest`, `RealisationProjetExport`, `RealisationProjetImport`, `RealisationProjetSeeder` (classes enfants vides sans surcharge), vues de base V1 (`create`, `edit`, `index`, `show`, `_edit`, `_fields`, `_index`, `_show`, `_table`) portant le verrou V1 intact sans modification développeur dans l'historique Git.
  - Note sur `App/Exports/RealisationProjetsPV.php` : utilisé par `AffectationProjetController`, hors périmètre `RealisationProjet`.

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Modèle & Observer :**
  - Reporter `$with`, `__toString()`, `casts()`, scope global `apprenant_actif`, `calculerNoteAvecEchelle()` et `generateReference()` dans `Models/RealisationProjet.php`.
  - Conserver `Observers/RealisationProjetObserver.php`.
- **Service, Cohabitation V1/V3 & Filtres (`StatelessQueryTrait`) :**
  - Migrer `RealisationProjetService.php` sur `Base3Service` en conservant les `8` traits, `$index_with_relations`, `defaultSort` (`note_cache desc`) et **activer `use V1CompatibilityTrait;`** car `RealisationTache` (`PkgRealisationTache`), `EvaluationRealisationProjet` (`PkgEvaluateurs`), `EtatsRealisationProjet` (`PkgRealisationProjets`) et `Apprenant` (`PkgApprenants`) sont encore en V1.
  - Remplacer `ViewState` / `SessionState` dans `RealisationProjetGetterTrait::initFieldsFilterable()` et `RealisationProjetController::index()` par `StatelessQueryTrait`, `$uiContext`, `$filters` et `UrlQuerySync` (filtres `AffectationProjet.Groupe_id` dynamique vers `affectationProjets.getData`, `affectation_projet_id`, `apprenant_id`, `etats_realisation_projet_id` + scoping `formateur_id` et `scope_groupe_apprenant_id`).
- **Relations `EditHasMany` & Show :**
  - `LivrablesRealisation` (V3) est généré en onglet `edit_has_many` dans `_fields.blade.php` ; `RealisationTache` (`PkgRealisationTache`) étant encore V1 est ignoré par `isModelCrudV3` lors du `-i` (à réactiver après migration de `RealisationTache`, ou gérer le lien contextuel V1/V3 en Phase 2 si requis).
  - Vérifier dans `custom/_show.blade.php` l'affichage de `showFields/affectationProjet`, `note_cache`, `etatsRealisationProjet` (attention : `custom/fields/etatsRealisationProjet.blade.php` était référencé en V1 dans `_table`/`_show` mais absent du disque) et les résumés `hasMany` (`livrablesRealisations`, `evaluationRealisationProjets`).
- **Vues `custom/` & Traductions :**
  - Restaurer `resources/lang/fr/realisationProjet.php` depuis l'archive si écrasé par `-i`.
  - Restaurer `<x-guide-aide-button />` dans `custom/_index.blade.php` si `!($isMany ?? false)`.
  - Adapter `custom/_table.blade.php` et `custom/fields/*` (`affectationProjet`, `livrablesRealisations`, `note_cache`, `progression_validation_cache`) vers les colonnes/templates V3 (`dataGrid`).
