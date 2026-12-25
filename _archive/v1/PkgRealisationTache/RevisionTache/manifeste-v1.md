# Manifeste d'Archive V1 : `PkgRealisationTache / RevisionTache`

- **Date d'archivage :** `2026-12-25 18:35`
- **Entité cible :** `modules/PkgRealisationTache/Models/RevisionTache.php`
- **Archive :** `_archive/v1/PkgRealisationTache/RevisionTache/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Traits :**
  - `Models/RevisionTache.php` (`$casts` pour `tentative`, `date_demande`, `date_soumission`, `date_validation`, `est_valide`, et `booted()` hooks `saved`/`deleted` appelant `RevisionTacheService::synchroniserCacheRevisionDepuisRevisionTaches()`).
  - `Services/RevisionTacheService.php` (`extraireMessageFormateur()`, `enregistrerDemandeRevision()`, `synchroniserCacheRevisionDepuisRevisionTaches()`, hooks `afterCreateRules()`, `afterUpdateRules()`, `afterDeleteRules()`).
  - `Controllers/`, `App/Requests/`, `App/Exports/`, `App/Imports/`, `Database/Seeders/` : coquilles vides sans logique métier.
- **Vues `custom/` & traductions :**
  - `resources/lang/fr/revisionTache.php` (fichier V1 avec marqueur `ESSARRAJ Fouad`, libellés par défaut).
  - `resources/lang/fr/PkgRealisationTache.php` (copie de référence package).
  - Toutes les vues `resources/views/revisionTache/custom/*.blade.php` sont des `@extends` vides de 1 ligne.
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun (`Base*`, `Routes/RevisionTacheRoute.php` et vues de base V1 intacts).

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Mode cible :** `full_crud`.
- **Backend :**
  - Vérifier la conservation dans `Models/RevisionTache.php` de `$casts` et `booted()` (`saved` / `deleted`).
  - Porter dans `Services/RevisionTacheService.php` (héritant de `Base3Service`) `extraireMessageFormateur()`, `enregistrerDemandeRevision()`, `synchroniserCacheRevisionDepuisRevisionTaches()` et les hooks `afterCreateRules()`, `afterUpdateRules()`, `afterDeleteRules()` (vérifier les signatures de hooks dans `Base3Service`).
  - Activer `use V1CompatibilityTrait;` dans `RevisionTacheService.php` tant que `RealisationTache` parent reste en V1.
