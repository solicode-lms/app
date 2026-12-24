# UI & Paramétrage : `PkgCreationProjet`

## 1. Mode UI & Cohabitation V1 / V3
- **Entités V3 (`Base3Service`, `CrudController`, `gapp-ui` Alpine.js + `iziModal`) :** `Projet` (avec ses `6` onglets `EditHasMany` V3 : `AffectationProjet`, `MobilisationUa`, `EquipeProjet`, `Tache`, `Livrable`, `Resource`), `Resource`, `Livrable`, `MobilisationUa`, `EquipeProjet`.
- **Entité encore V1 (`TableUI` + `ViewState`) :** `NatureLivrable`.
- **Pont V1 ➔ V3 (`V1CompatibilityTrait`) :** `Base3Service` embarque `V1CompatibilityTrait` pour la cohabitation avec les parents encore en V1 (`PkgApprenants::Groupe` ➔ `projet._index`, `NatureLivrable` ➔ `livrable._index`).
- **Enrichissement contextuel V1/V3 :** `MobilisationUaService::prepareDataForIndexView()` alimente `mobilisationUa_relationData['uniteApprentissages']` et `EquipeProjetService::prepareDataForIndexView()` alimente `equipeProjet_relationData['sysColors']` et `apprenants`.

## 2. Eager Loading, Filtres & Édition Inline
- **`Projet` (V3) :** `$paginationLimit = 40` ; `$index_with_relations = ['filiere', 'formateur', 'sessionFormation', 'livrables', 'resources', 'mobilisationUas.uniteApprentissage.microCompetence.competence', 'affectationProjets.groupe']` ; filtres stateless `filiere_id` (chaîné vers `affectationProjets.groupe_id`), `affectationProjets.groupe_id`, `formateur_id` (sans filtre `session_formation_id`) ; stats `Total`, `Affectés`, `Non affectés`, `Évalués (N2/N3)` ; inline `ordre`, `titre`.
- **`Livrable` (V3) :** `$index_with_relations = ['natureLivrable', 'projet', 'taches']` ; filtres stateless `nature_livrable_id`, `projet_id` ; inline `nature_livrable_id`, `titre`.
- **`MobilisationUa` (V3) :** `$index_with_relations = ['uniteApprentissage', 'projet']` ; filtres stateless `unite_apprentissage_id`, `projet_id` ; inline `unite_apprentissage_id`.
- **`EquipeProjet` (V3) :** `$index_with_relations = ['sysColor', 'projet', 'apprenants']` ; filtres stateless `sys_color_id`, `projet_id` ; inline `nom`.
- **`Resource` (V3) :** `$index_with_relations = ['projet']` ; filtre stateless `projet_id` ; inline `nom`, `lien`.

## 3. Routes Custom & Vues `custom/` V3
- **Routes custom (`@DynamicPermissionIgnore`) :**
  - `GET /admin/PkgCreationProjet/mobilisationUas/unite-apprentissages-by-projet` (`mobilisationUas.uniteApprentissagesByProjet`, inclut barèmes/critères pour pré-remplissage V3).
  - `GET /admin/PkgCreationProjet/equipeProjets/apprenants-by-projet` (`equipeProjets.apprenantsByProjet`).
  - `GET /admin/PkgCreationProjet/projets/clonerProjet/{id}` (`projets.clonerProjet`, JSON AJAX / redirection).
- **Vues `custom/` V3 :**
  - `projet/custom/_index.blade.php` : `<x-guide-aide-button />` sur l'index autonome et suppression du filtre `session_formation_id`.
  - `projet/custom/_table.blade.php` : carte Projet (`sessionFormation`, `affectationProjets` avec liens, `formateur`, `Auto/Manuel`, `mobilisationUas`, `resources`), colonne `livrables_items`, boutons `voirTaches` (`/admin/PkgCreationTache/taches?filters[projet_id]=...`) et `clonerProjet` (confirmation `Swal.fire` + `fetch`).
  - `projet/custom/_fields.blade.php` : réduit à `@extends('PkgCreationProjet::projet._fields')` (zéro `<script>` custom) ; cascade `filiere_id ➔ session_formation_id, groupe_id` gérée nativement par `dynamicDropdown` + `entityFormModal` (`GroupeService::getData()` scopé formateur), pré-remplissage `session_formation_id ➔ titre, travail_a_faire, critere_de_travail` via `computedTargets` + `ProjetCalculTrait::dataCalcul()`, verrouillage formateur `1` filière / `1` groupe + pré-chargement initial des sessions dans `ProjetService::getFormateurSelectCollections()`, et persistance `persistInLocalStorageOnCreate` (`localStorageFields`).
  - `mobilisationUa/custom/_fields.blade.php` : filtrage UA actif même si `projet_id` est verrouillé et remplissage direct barèmes (`4`/`2` par défaut) + critères depuis `uniteApprentissagesByProjet` sans `DataCalcul`.
  - `equipeProjet/custom/_fields.blade.php` : alerte `#regle-gestion-taches-equipe-alert`, `Swal.fire` et filtrage `apprenants` par `projet_id` (onglet `taches` actif).
