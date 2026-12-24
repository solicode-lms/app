# Manifeste d'Archive V1 : `PkgCreationTache / Tache`

- **Date d'archivage :** `2026-12-23 13:40`
- **Entité cible :** `modules/PkgCreationTache/Models/Tache.php`
- **Archive :** `_archive/v1/PkgCreationTache/Tache/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Traits :**
  - `Models/Tache.php` (`$with = []`, `__toString()`, `generateReference()`, `isPrototype()`, `getSeuilLiveCoding()`).
  - `Services/TacheService.php` (4 traits, `$index_with_relations = ['projet', 'livrables']`, `$ordreGroupColumn = "projet_id"`).
  - `Services/Traits/Tache/TacheActionsTrait.php` (`233` lignes).
  - `Services/Traits/Tache/TacheCrudTrait.php` (`272` lignes : `beforeCreateRules` `__abort_creation`, `applyBusinessRules`, `afterCreateRules`/`afterUpdateRules`/`destroy` `touch()`).
  - `Services/Traits/Tache/TacheGetterTrait.php` (`99` lignes : `getData` `equipe_projet_id` incluant `IS NULL`).
  - `Services/Traits/Tache/TacheRelationsTrait.php` (`106` lignes).
- **Traductions sans lock V1 :**
  - `resources/lang/fr/tache.php` (`'ordre' => '#'`, `'note' => 'Barème'`, `'is_live_coding_task' => 'Mode live coding'`, etc. ; note : `'mobilisation_ua_id' => 'aaa'` à corriger en `'Unité d\'apprentissage'`).
- **Vues `custom/` :**
  - `resources/views/tache/custom/_index.blade.php` (`4` lignes `@extends`).
  - `resources/views/tache/custom/fields/titre.blade.php` (`94` lignes : `<article class="tache-card">` avec `--equipe-color`, `chapitre`, `phaseEvaluation`, `description`, `priorite`, `dateDebut`/`dateFin`, `note`, `is_live_coding_task`, `mobilisationUa`, `equipeProjet`).
  - `resources/views/tache/custom/fields/note.blade.php` (`3` lignes : `note / projet->total_notes`).
  - `resources/views/tache/custom/forms/seuil_live_coding.blade.php` (`59` lignes : unité `%`, visibilité conditionnelle selon `is_live_coding_task`).
- **Fichiers `Base/` / Vues de base intacts exclus :**
  - `BaseTache*`, `TacheRoute.php`, `TacheController.php`, `TacheRequest.php`, `TacheExport.php`, `TacheImport.php`, `TacheSeeder.php`, vues de base `_table`/`_fields`/`_show` (historique Git vérifié : uniquement générations Gapp + suppression `LabelProjet`).

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Filtres & Ordre :** préserver `$ordreGroupColumn = "projet_id"`, Drag & Drop `#ordre` et `getData` `equipe_projet_id` (`IS NULL`).
- **Tableau Alpine (`custom/_table.blade.php`) :** porter `<article class="tache-card">` et `note / projet.total_notes` via `@section('tache-table-tbody')` et sérialisation `TacheController` (avec `V1CompatibilityTrait` pour `Projet` V1 et `RealisationTache` V1).
- **Formulaire (`custom/_fields.blade.php`) :** porter le toggle dynamique `is_live_coding_task` ➔ `seuil_live_coding` (`%`) sans imbriquer de `<form>`.
