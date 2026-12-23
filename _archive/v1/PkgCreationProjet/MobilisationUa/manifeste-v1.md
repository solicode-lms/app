# Manifeste d'Archive V1 : `PkgCreationProjet / MobilisationUa`

- **Date d'archivage :** `2026-12-23 12:33`
- **Entité cible :** `modules/PkgCreationProjet/Models/MobilisationUa.php`
- **Archive :** `_archive/v1/PkgCreationProjet/MobilisationUa/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Traits :**
  - `Models/MobilisationUa.php` (`__toString()` via `$this->uniteApprentissage`)
  - `Services/MobilisationUaService.php` (délégation vers les 3 Traits)
  - `Services/Traits/MobilisationUa/MobilisationUaCrudTrait.php` (`beforeCreateRules()`, `afterCreateRules()`, `afterUpdateRules()`, `destroy()`, `deleteAssociatedTasks()`, `enrichDataWithUaCriteriaAndBareme()`)
  - `Services/Traits/MobilisationUa/MobilisationUaDataCalculTrait.php` (`dataCalcul()` enrichissant critères et barèmes N2/N3 avec repli `4` et `2`)
  - `Services/Traits/MobilisationUa/MobilisationUaRelationsTrait.php` (`syncN2N3TasksWithMobilisedUa()`)
  - `Controller`, `Request`, `Export`, `Import`, `Seeder` : vides / héritages standards sans surcharge métier (non archivés)
- **Langue sans lock :**
  - `resources/lang/fr/mobilisationUa.php` (libellés FR personnalisés pour critères, barèmes, `unite_apprentissage_id`, `singular`/`plural`)
- **Vues `custom/` & vues supplémentaires non générées :**
  - `resources/views/mobilisationUa/custom/fields/criteres_evaluation_prototype.blade.php`
  - `resources/views/mobilisationUa/custom/fields/criteres_evaluation_projet.blade.php`
  - Les vues `custom/*.blade.php` standards sont des stubs `@extends` d'une seule ligne (non archivées)
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun : tous les fichiers `Base/` et les vues de base portent un lock V1 intact sans modification métier dans `git log`.

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Modèle (`Models/MobilisationUa.php`) :**
  - Porter `__toString()` retournant `$this->uniteApprentissage ? $this->uniteApprentissage->__toString() : ""`.
- **Service & 3 Traits (`Services/MobilisationUaService.php` + `Traits/MobilisationUa/*`) :**
  - Porter les 3 Traits (`MobilisationUaCrudTrait`, `MobilisationUaDataCalculTrait`, `MobilisationUaRelationsTrait`) sur `Base3Service`.
  - Dans `MobilisationUaCrudTrait` : préserver la vérification d'unicité `(projet_id, unite_apprentissage_id)` (`BlException`), l'enrichissement automatique des critères N2/N3, la création des tâches N1/N2/N3, `$item->projet->touch()`, `syncN2N3TasksWithMobilisedUa()` et la suppression en cascade `deleteAssociatedTasks()`.
  - Dans `MobilisationUaDataCalculTrait` : adapter `dataCalcul($data)` à `Base3Service` et maintenir `V1CompatibilityTrait` tant que le parent `Projet` ou l'enfant `Tache` restent en V1.
- **Formulaire, `dataCalcul` & Filtrage UA :**
  - Porter `data-calcul="true"` sur le champ `unite_apprentissage_id` pour déclencher le calcul dynamique des critères et barèmes.
  - Filtrer les `UniteApprentissage` proposées selon la `filiere_id` du `Projet` parent (sans `ViewState`).
  - Adapter les rendus HTML riches `custom/fields/criteres_evaluation_prototype.blade.php` et `criteres_evaluation_projet.blade.php` en V3.
- **Relations `EditHasMany` / Parents :**
  - L'onglet `EditHasMany` vers `Tache` (`PkgCreationTache::tache`) sera ignoré par la garde V1/V3 lors de la génération jusqu'à la conversion de `Tache` en V3 (Jalon 3).
- **Traduction (`resources/lang/fr/mobilisationUa.php`) :**
  - Restaurer tous les libellés FR archivés.
