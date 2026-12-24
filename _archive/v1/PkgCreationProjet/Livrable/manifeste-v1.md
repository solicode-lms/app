# Manifeste d'Archive V1 : `PkgCreationProjet / Livrable`

- **Date d'archivage :** `2026-12-23 12:32`
- **Entité cible :** `modules/PkgCreationProjet/Models/Livrable.php`
- **Archive :** `_archive/v1/PkgCreationProjet/Livrable/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Traits :**
  - `Models/Livrable.php` (`$with = ['natureLivrable']`, `generateReference()`)
  - `Services/LivrableService.php` (`$index_with_relations = ['projet']`, hooks `afterCreateRules()`, `afterUpdateRules()`, surcharge `destroy()` avec `$livrable->projet->touch()`)
  - `Controller`, `Request`, `Export`, `Import`, `Seeder` : vides / héritages standards sans surcharge métier (non archivés)
- **Langue sans lock :**
  - `resources/lang/fr/livrable.php` (libellé custom `'is_affichable_seulement_par_formateur' => 'Affichage réservé au formateur'`)
- **Vues `custom/` & vues supplémentaires non générées :**
  - Aucune vue `custom/*.blade.php` modifiée (stubs `@extends` d'une seule ligne uniquement)
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun : tous les fichiers `Base/` et les vues de base portent un lock V1 intact sans modification métier dans `git log`.

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Modèle (`Models/Livrable.php`) :**
  - Porter `protected $with = ['natureLivrable'];`.
  - Porter `generateReference(): string` retournant `$this->projet->reference . "-" . $this->titre`.
- **Service (`Services/LivrableService.php`) :**
  - Porter `$index_with_relations = ['projet']` (ou équivalent eager-load `Base3Service`).
  - Porter `afterCreateRules($livrable)`, `afterUpdateRules($livrable)` et `destroy($id)` pour déclencher `$livrable->projet->touch()` sur création, mise à jour et suppression.
- **Relations `EditHasMany` / Parents :**
  - `Livrable` est un sous-CRUD enfant de `Projet` (et lié à `NatureLivrable` / `Tache`). Activer `use V1CompatibilityTrait;` tant que le parent `Projet` reste en V1.
- **Traduction (`resources/lang/fr/livrable.php`) :**
  - Conserver `'is_affichable_seulement_par_formateur' => 'Affichage réservé au formateur'`.
