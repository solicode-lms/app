# Manifeste d'Archive V1 : `PkgRealisationTache / HistoriqueRealisationTache`

- **Date d'archivage :** `2026-12-25 18:35`
- **Entité cible :** `modules/PkgRealisationTache/Models/HistoriqueRealisationTache.php`
- **Archive :** `_archive/v1/PkgRealisationTache/HistoriqueRealisationTache/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Traits :**
  - `Services/HistoriqueRealisationTacheService.php` (`enregistrerChangement(RealisationTache $realisationTache, array $nouveauxChamps)` avec notification `NotificationType::FEEDBACK_FORMATEUR` sur `remarques_formateur`, et `hasUserActivityBetween(int $userId, Carbon $start, Carbon $end)`).
  - `Models/`, `Controllers/`, `App/Requests/`, `App/Exports/`, `App/Imports/`, `Database/Seeders/` : coquilles vides sans logique métier.
- **Vues `custom/` & traductions :**
  - `resources/views/historiqueRealisationTache/custom/fields/dateModification.blade.php` (affichage `diffForHumans()` avec tooltip date complète).
  - `resources/lang/fr/historiqueRealisationTache.php` (traductions françaises sans lock V1 : `'singular' => 'Modification'`, `'plural' => 'Historique des modifications'`, `'dateModification'`, `'changement'`, `'realisation_tache_id'`, `'isFeedback'`).
  - `resources/lang/fr/PkgRealisationTache.php` (copie de référence package).
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - `resources/views/historiqueRealisationTache/_index.blade.php` : lock V1 modifié (`{{-- Ce fichier est maintenu par ESSARRAJ historiqueRealisationTache-crud-filter-form : il donne form in form with dans RelaisationTache --}}`) avec retrait du `<form id="historiqueRealisationTache-crud-filter-form">` pour éviter l'imbrication de `<form>` dans `RealisationTache`.

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Mode cible :** `embedded_crud` (sous-CRUD embarqué dans `RealisationTache`).
- **Backend (`Services/HistoriqueRealisationTacheService.php`) :**
  - Hérite désormais de `BaseHistoriqueRealisationTacheService` (`Base3Service`).
  - Reporter `enregistrerChangement()` et `hasUserActivityBetween()` depuis l'archive.
  - Activer `use V1CompatibilityTrait;` tant que `RealisationTache` parent reste en V1 (onglet `EditHasMany` / inclusion `_index`).
- **Vues `custom/` & champ :**
  - Porter `custom/fields/dateModification.blade.php` (`diffForHumans()` + tooltip) dans la V3 (`custom/fields/dateModification.blade.php`).
  - En V3, la grille `gapp-ui` utilise Alpine/GET sans `<form>` imbriqué de filtre : vérifier qu'aucun `<form>` n'est imbriqué quand `HistoriqueRealisationTache` est embarqué dans `RealisationTache` (qui est encore V1 dans un `<form>` en Phase 2 intermédiaire).
- **Traductions :** Restaurer `resources/lang/fr/historiqueRealisationTache.php` si `make:crud -i` a réinitialisé les libellés.
