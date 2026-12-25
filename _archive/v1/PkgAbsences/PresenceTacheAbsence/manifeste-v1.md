# Manifeste d'Archive V1 : `PkgAbsences / PresenceTacheAbsence`

- **Date d'archivage :** `2026-12-25 18:35`
- **Entité cible :** `modules/PkgAbsences/Models/PresenceTacheAbsence.php`
- **Archive :** `_archive/v1/PkgAbsences/PresenceTacheAbsence/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Traits :**
  - `Models/PresenceTacheAbsence.php` (`generateReference()` : format `PTA-P{presence_id}-RT{realisation_tache_id}` ou fallback `PTA-{uuid}`)
  - `Services/PresenceTacheAbsenceService.php`, `Controllers/PresenceTacheAbsenceController.php`, `App/Requests/`, `App/Exports/`, `App/Imports/`, `Database/Seeders/` : coquilles vides sans logique métier.
- **Vues `custom/` & traductions :**
  - `resources/lang/fr/presenceTacheAbsence.php` (fichier V1 avec marqueur `ESSARRAJ Fouad`, libellés par défaut).
  - Toutes les vues `resources/views/presenceTacheAbsence/custom/*.blade.php` sont des `@extends` vides de 1 ligne.
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun (`Base*`, `Routes/PresenceTacheAbsenceRoute.php` et vues de base V1 intacts).

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Mode cible :** `embedded_crud` (sous-CRUD embarqué).
- **Modèle :** Vérifier la conservation de `generateReference()` dans `Models/PresenceTacheAbsence.php` après `-i`.
- **Relations `EditHasMany` / Parents :** Activer `use V1CompatibilityTrait;` dans `PresenceTacheAbsenceService.php` tant que `Presence` (`PkgAbsences`) ou `RealisationTache` (`PkgRealisationTache`) reste en V1 et charge ou interagit avec `PresenceTacheAbsence`.
- **Filtres & Scope / Statistiques / Vues :** Aucune personnalisation V1 dans `Service`, `Controller` ou `custom/`.
