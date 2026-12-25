# Manifeste d'Archive V1 : `PkgRealisationTache / TacheAffectation`

- **Date d'archivage :** `2026-12-25 18:48`
- **Entité cible :** `modules/PkgRealisationTache/Models/TacheAffectation.php`
- **Archive :** `_archive/v1/PkgRealisationTache/TacheAffectation/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Traits (`5` fichiers) :**
  - `Models/TacheAffectation.php` (`$casts` pour `apprenant_live_coding_cache` et `date_fin_live_coding_collectif`, `getFillable()`, `getSeuilLiveCoding()`).
  - `Services/TacheAffectationService.php` (`use TacheAffectationEncadrementWidgetTrait`, `mettreAjourTacheProgression`, `lancerLiveCodingSiEligible`, `getLiveCodingTutorielActif`, etc.).
  - `Services/Traits/TacheAffectation/TacheAffectationEncadrementWidgetTrait.php` (`updateSeuilLiveCodingDepuisWidget` et requêtes widget encadrement).
  - `Controllers/TacheAffectationController.php` (`updateSeuilLiveCoding` avec `@DynamicPermissionIgnore`).
  - `Routes/TacheAffectationRoute.custom.php` (`tacheAffectations.updateSeuilLiveCoding`).
- **Langues (`2` fichiers) :**
  - `resources/lang/fr/tacheAffectation.php` (libellés traduits personnalisés).
  - `resources/lang/fr/PkgRealisationTache.php` (nom et icône du package).
- **Vues `custom/` & vues supplémentaires non générées (`1` fichier) :**
  - `resources/views/tacheAffectation/custom/forms/seuil_live_coding.blade.php` (champ numérique `%` avec borne `1..100` et texte d'aide).
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun (`Base*`, `TacheAffectationRoute.php` et vues de base portaient intact le lock V1 `ESSARRAJ Fouad` ; `TacheAffectationRequest`, `TacheAffectationExport`, `TacheAffectationImport`, `TacheAffectationSeeder` et les `9` vues `custom/*.blade.php` standards sont des stubs vides).

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Filtres & Scope :** Vérifier `initFieldsFilterable()` et les scopes parents (`AffectationProjet`, `Tache`) sur `StatelessQueryTrait` / `Base3Service`.
- **Statistiques & Vues :** Restaurer/adapter le widget ou les stats si utilisés et vérifier l'onglet `EditHasMany` `realisation_taches` (déjà en V3 après la migration de `RealisationTache`).
- **Relations `EditHasMany` / Parents :** Activer `use V1CompatibilityTrait;` dans `TacheAffectationService.php` tant que `AffectationProjet` ou `Tache` restent en V1.
- **Champs inline, `dataCalcul` & modales :** Porter `custom/forms/seuil_live_coding.blade.php` (sans `<form>` imbriqué), `TacheAffectationController::updateSeuilLiveCoding` et `TacheAffectationRoute.custom.php`.
