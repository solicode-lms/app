# Manifeste d'Archive V1 : `PkgRealisationProjets / AffectationProjet`

- **Date d'archivage :** `2026-12-23 13:45`
- **Entité cible :** `modules/PkgRealisationProjets/Models/AffectationProjet.php`
- **Archive :** `_archive/v1/PkgRealisationProjets/AffectationProjet/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant, Observer & Traits :**
  - `Models/AffectationProjet.php` (`$with`, `__toString()`, `generateReference()`, `getMoyenneSeuilBlocage()`, `getSeuilLiveCoding()`).
  - `Observers/AffectationProjetObserver.php` (`createdObserverJob`, `deletedObserverJob` via `JobManager`).
  - `Services/AffectationProjetService.php` (`5` traits, `$index_with_relations = ['evaluateurs']`, `createInstance()`).
  - `Services/Traits/AffectationProjet/AffectationProjetCalculTrait.php`.
  - `Services/Traits/AffectationProjet/AffectationProjetCrudTrait.php` (`createInstance()`, `beforeCreateRules`, `beforeUpdateRules`, `afterCreateRules`, `afterUpdateRules`, `beforeDeleteRules`).
  - `Services/Traits/AffectationProjet/AffectationProjetGetterTrait.php` (`getDataHasEvaluateurs`, `getApprenantsIdsByProjet`, getters).
  - `Services/Traits/AffectationProjet/AffectationProjetJobTrait.php` (`createdObserverJob`, `deletedObserverJob`).
  - `Services/Traits/AffectationProjet/AffectationProjetWidgetTrait.php` (`getProjetsActifsPourFormateur`).
  - `Controllers/AffectationProjetController.php` (`getDataHasEvaluateurs`, `exportPV`, `dataForCreateView`, `dataForEditView` filtrant `groupes` par `filiere_id` et exclusion déjà affectés).
  - `Routes/AffectationProjetRoute.custom.php` (`getDataHasEvaluateurs`) et `Routes/AffectationProjetRoute.php` (trace de `exportPV`).
- **Traductions sans lock V1 :**
  - `resources/lang/fr/affectationProjet.php`.
- **Vues `custom/` :**
  - `resources/views/affectationProjet/custom/_index.blade.php` (`<x-guide-aide-button />`).
  - `resources/views/affectationProjet/custom/fields/affectationProjet.blade.php`.
  - `resources/views/affectationProjet/custom/forms/seuil_blocage_minutes.blade.php` (unité `min`, moyenne système + `#btn_appliquer_moyenne`, `localStorage`).
  - `resources/views/affectationProjet/custom/forms/seuil_live_coding.blade.php` (unité `%`, défaut `50`, `localStorage`).
- **Fichiers `Base/` / Vues de base intacts exclus :**
  - `BaseAffectationProjet*`, `AffectationProjetRequest/Export/Import/Seeder`, vues de base `_table`/`_fields`/`_show` (historique Git vérifié : générations Gapp uniquement).

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Permission & Tableau (`custom/_table.blade.php`) :** vérifier `permissions.exportPV` (`exportPV-affectationProjet`) sur le bouton `Exporter PV en Excel`.
- **En-tête (`custom/_index.blade.php`) :** restaurer `<x-guide-aide-button />` si `!($isMany ?? false)`.
- **Contrôleur, Routes & Formulaire (`custom/_fields.blade.php`) :** porter `getDataHasEvaluateurs`, `exportPV`, `groupesByProjet`, `sousGroupesByGroupe`, valeurs par défaut `create()` (`seuil_blocage_minutes`, `seuil_live_coding`, `echelle_note_cible`, dates), `V1CompatibilityTrait`, et UX `localStorage` + bouton moyenne.
