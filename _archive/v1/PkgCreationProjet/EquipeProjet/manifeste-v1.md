# Manifeste d'Archive V1 : `PkgCreationProjet / EquipeProjet`

- **Date d'archivage :** `2026-12-23 12:33`
- **Entité cible :** `modules/PkgCreationProjet/Models/EquipeProjet.php`
- **Archive :** `_archive/v1/PkgCreationProjet/EquipeProjet/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Traits :**
  - `Models/EquipeProjet.php` (`protected $with = ['sysColor'];`)
  - `Services/EquipeProjetService.php` (`beforeUpdateRules()` avec blocage `BlException` hors `TODO`, `afterCreateRules()`, `afterUpdateRules()`, `affecterTachesEquipeAuxApprenants()`)
  - `Controllers/EquipeProjetController.php` (`dataForCreateView()` et `dataForEditView()` filtrant `apprenants` selon `groupe_id` du `Projet` parent)
  - `Request`, `Export`, `Import`, `Seeder` : vides / héritages standards sans surcharge métier (non archivés)
- **Langue sans lock :**
  - `resources/lang/fr/equipeProjet.php` (`'singular' => 'Équipe'`, `'plural' => 'Équipes'`)
- **Vues `custom/` & vues supplémentaires non générées :**
  - `resources/views/equipeProjet/custom/forms/apprenants.blade.php` (alerte `#regle-gestion-taches-equipe-alert` + confirmation `Swal.fire` sur `select2:unselecting`)
  - Les vues `custom/*.blade.php` standards sont des stubs `@extends` d'une seule ligne (non archivées)
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun : tous les fichiers `Base/` et les vues de base portent un lock V1 intact sans modification custom hors métadonnées dans `git log`.

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Modèle (`Models/EquipeProjet.php`) :**
  - Porter `protected $with = ['sysColor'];`.
- **Service (`Services/EquipeProjetService.php`) :**
  - Porter `beforeUpdateRules()` (blocage `BlException` si un apprenant retiré possède des réalisations hors état `TODO`, sinon mémorisation pour suppression), `afterCreateRules()`, `afterUpdateRules()` et `affecterTachesEquipeAuxApprenants()`.
  - Activer `use V1CompatibilityTrait;` tant que le parent `Projet` ou l'enfant `Tache` restent en V1.
- **Contrôleur & Filtres sans `ViewState` (`Controllers/EquipeProjetController.php`) :**
  - Remplacer `$this->viewState->get('scope.equipeProjet.projet_id')` / `dataForCreateView` / `dataForEditView` par le mécanisme V3 (`CrudController`, `$filters` / `$uiContext` / requête stateless) pour filtrer les `apprenants` selon le `groupe_id` du `Projet`.
- **Vue Formulaire `apprenants` (`custom/forms/apprenants.blade.php` / `custom/_fields.blade.php`) :**
  - Porter `#regle-gestion-taches-equipe-alert` et la confirmation `Swal.fire` lors du retrait d'un apprenant déjà membre (`initialMembers`), en compatibilité avec `entityFormModal` Alpine V3.
- **Relations `EditHasMany` / Parents :**
  - L'onglet `EditHasMany` vers `Tache` (`PkgCreationTache::tache`) sera ignoré par la garde V1/V3 lors de la génération jusqu'à la conversion de `Tache` en V3 (Jalon 3).
- **Traduction (`resources/lang/fr/equipeProjet.php`) :**
  - Restaurer `'singular' => 'Équipe'`, `'plural' => 'Équipes'` et les libellés associés.
