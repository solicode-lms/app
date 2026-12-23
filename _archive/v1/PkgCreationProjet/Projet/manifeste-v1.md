# Manifeste d'Archive V1 : `PkgCreationProjet / Projet`

- **Date d'archivage :** `2026-12-23 14:17`
- **Entité cible :** `modules/PkgCreationProjet/Models/Projet.php`
- **Archive :** `_archive/v1/PkgCreationProjet/Projet/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Traits :**
  - `Models/Projet.php` (`$with = ['filiere', 'formateur']`, `$casts`, `scopeSessionsFormation()`, `isSessionFormation()`, `taches()`, `getTotalNotesAttribute()`, `generateReference()`, `__toString()`).
  - `Services/ProjetService.php` (`$paginationLimit = 40`, 4 traits, `$index_with_relations`, `initFieldsFilterable()`, `getTasksConfig()`, `fixPhasesForExistingTasks()`, `getBareme()`).
  - `Services/Traits/Projet/ProjetActionsTrait.php` (`clonerProjet()`, `addDefaultLivrables()`).
  - `Services/Traits/Projet/ProjetCalculTrait.php` (`dataCalcul()` depuis `session_formation_id`).
  - `Services/Traits/Projet/ProjetCrudTrait.php` (`createInstance()`, `beforeCreateRules()` `ordre = 1` + `sessionState`, `afterCreateRules()`, `reorderTasksByPhase()`, `beforeDeleteRules()`, `beforeUpdateRules()`).
  - `Services/Traits/Projet/ProjetRelationsTrait.php` (`initializeProjectStructure()`, `createMobilisationFromSession()`).
  - `Routes/ProjetRoute.php` (trace de `projets.clonerProjet`).
- **Traductions sans lock V1 :**
  - `resources/lang/fr/projet.php`.
- **Vues `custom/` :**
  - `resources/views/projet/custom/_index.blade.php` (`<x-guide-aide-button />`).
  - `resources/views/projet/custom/fields/titre.blade.php` (`titre`, `sessionFormation`, `affectationProjets`, `formateur`, `Auto/Manuel`, `mobilisationUas`, `resources`).
  - `resources/views/projet/custom/fields/taches.blade.php`.
  - `resources/views/projet/custom/forms/{filiere_id,formateur_id,groupe_id,session_formation_id}.blade.php` (verrouillage en édition, cascade `filiere_id` ➔ `session_formation_id` & `groupe_id` en création, `data-calcul`, visibilité `formateur_id` admin).
- **Fichiers `Base/` / Vues de base intacts exclus :**
  - `BaseProjet*`, `ProjetController.php` (vide), `ProjetRequest/Export/Import/Seeder` (stubs), vues de base V1 `_edit`/`_fields`/`_index`/`_show`/`_table` (historique Git vérifié : générations Gapp + suppression `LabelProjet`).

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Suppression `*State` :** remplacer `$this->sessionState->get('formateur_id')` dans `ProjetCrudTrait` et `ProjetActionsTrait`, et `$this->viewState->getScopeVariables()` dans `ProjetService::initFieldsFilterable()`.
- **Contrat V3 `dataCalcul(array $data): array` :** adapter `ProjetCalculTrait` et raccorder Select2 `session_formation_id` à `data-calcul="true"`.
- **Actions & Carte (`custom/_table.blade.php`) :** porter la carte `titre`, `livrables_items`, `voirTaches` (`/admin/PkgCreationTache/taches?filters[projet_id]=...`) et `clonerProjet` (confirmation `Swal.fire` + fetch JSON), avec `permissions.clonerProjet` / `permissions.voirTaches` via `ProjetController::buildEntityPermissions()`.
- **Formulaire (`custom/_fields.blade.php`) :** verrouiller `filiere_id`, `groupe_id`, `session_formation_id` en `mode === 'edit'`, activer la cascade `filiere_id` ➔ `sessionFormations` / `groupes` en `mode === 'create'`.
- **Cohabitation V1 :** `Base3Service` embarque `V1CompatibilityTrait` pour `PkgApprenants::Groupe`.
