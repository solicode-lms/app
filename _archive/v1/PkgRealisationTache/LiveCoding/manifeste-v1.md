# Manifeste d'Archive V1 : `PkgRealisationTache / LiveCoding`

- **Date d'archivage :** `2026-12-25 18:35`
- **Entité cible :** `modules/PkgRealisationTache/Models/LiveCoding.php`
- **Archive :** `_archive/v1/PkgRealisationTache/LiveCoding/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Traits :**
  - `Models/LiveCoding.php` (`$casts` pour `est_valide`, `tentative`, `date_passage`, et `booted()` hooks `saved`/`deleted` appelant `LiveCodingService::synchroniserCacheGatingDepuisLiveCodings()`).
  - `Services/LiveCodingService.php` (`enregistrerTentativeLiveCoding()`, `synchroniserCacheGatingDepuisLiveCodings()`, hooks `afterCreateRules()`, `afterUpdateRules()`, `afterDeleteRules()`).
  - `Controllers/`, `App/Requests/`, `App/Exports/`, `App/Imports/`, `Database/Seeders/` : coquilles vides sans logique métier.
- **Vues `custom/` & traductions :**
  - `resources/views/liveCoding/custom/_index.blade.php` (`<x-guide-aide-button />` dans `@section('liveCoding-crud-header')` hors `$isMany`).
  - `resources/lang/fr/liveCoding.php` (fichier V1 avec marqueur `ESSARRAJ Fouad`, libellés par défaut).
  - `resources/lang/fr/PkgRealisationTache.php` (copie de référence package).
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun (`Base*`, `Routes/LiveCodingRoute.php` et vues de base V1 intacts).

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Mode cible :** `full_crud`.
- **Backend :**
  - Vérifier la conservation dans `Models/LiveCoding.php` de `$casts` et `booted()` (`saved` / `deleted`).
  - Porter dans `Services/LiveCodingService.php` (héritant de `Base3Service`) `enregistrerTentativeLiveCoding()`, `synchroniserCacheGatingDepuisLiveCodings()` et les hooks `afterCreateRules()`, `afterUpdateRules()`, `afterDeleteRules()` (attention : vérifier les signatures exactes de `Base3Service` pour les hooks `afterCreate` / `afterUpdate` / `afterDelete` ou `afterCreateRules`!).
  - Activer `use V1CompatibilityTrait;` dans `LiveCodingService.php` tant que `RealisationTache` parent reste en V1.
- **Vues `custom/` :**
  - Ne pas reporter `<x-guide-aide-button />` dans `custom/_index.blade.php` (en V3, le bouton d'aide `?` global est porté par `admin-v3.blade.php` selon la règle `10-gouvernance-app-solicode-lms.md`).
