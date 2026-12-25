# Manifeste d'Archive V1 : `PkgRealisationTache / RealisationTache`

- **Date d'archivage :** `2026-12-25 18:48`
- **Entité cible :** `modules/PkgRealisationTache/Models/RealisationTache.php`
- **Archive :** `_archive/v1/PkgRealisationTache/RealisationTache/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Traits (`25` fichiers) :**
  - `Models/RealisationTache.php` (`$with`, colonne dynamique `formateur_name`, scope global `apprenant_actif`, relations `autresLiveCoding` et `liveCodings`, méthodes helper).
  - `Services/RealisationTacheService.php` (`$paginationLimit = 25`, `$index_with_relations`, `incrementerNombreRevisions`, `enregistrerEntreeFileLiveCoding`, `use` des traits).
  - `Services/Traits/RealisationTache/*.php` (`20` fichiers de traits : `AbsenceTrait`, `ActionsTrait`, `ChapitreUaTrait`, `CreationHookTrait`, `CrudTrait`, `FilterTrait`, `GetterTrait`, `JobTrait`, `MassCrudTrait`, `NoteTrait`, `RemediationTrait`, `WidgetAccompagnementTrait`, `WidgetApprenantTrait`, `WidgetDebutSeanceGroupTrait`, `WidgetDebutSeanceTrait`, `WidgetFileAttenteTrait`, `WidgetFormateurTrait`, `WidgetPilotageTrait`, `WidgetQueryTrait`, `WidgetRevisionTrait`).
  - `Controllers/RealisationTacheController.php` (`index` avec `ViewState` / `table-evaluation` pour évaluateur, `13` endpoints custom `@DynamicPermissionIgnore`).
  - `App/Requests/RealisationTacheRequest.php` (validation dynamique `max` sur `note` depuis `tache->note`).
  - `Routes/RealisationTacheRoute.custom.php` (`13` routes POST custom widgets / actions).
- **Langues (`2` fichiers) :**
  - `resources/lang/fr/realisationTache.php` (libellés personnalisés et clés `situation_*`, `inactif_*`, `seance_en_cours`).
  - `resources/lang/fr/PkgRealisationTache.php` (nom et icône du package).
- **Vues `custom/` & vues supplémentaires non générées (`19` fichiers) :**
  - `resources/views/realisationTache/custom/_index.blade.php` (`<x-guide-aide-button />`, bandeau des situations pédagogiques, panneau `#custom-etats-panel`, `ViewStateService`, scripts JS).
  - `resources/views/realisationTache/custom/_table.blade.php`, `custom/_table1.blade.php`, `custom/_table-evaluation.blade.php`, `custom/_show2.blade.php`.
  - `resources/views/realisationTache/custom/actions/livrablesRealisations.blade.php`.
  - `resources/views/realisationTache/custom/fields/` (`etatRealisationTache`, `nombre_livrables`, `note`, `remarque_evaluateur`, `tache`).
  - `resources/views/realisationTache/custom/forms/` (`is_live_coding`, `note`, `remarques_formateur`, `remarque_evaluateur`).
  - Vues supplémentaires hors `custom/` : `_show2.blade.php`, `_table-evaluation.blade.php`, `_bulk-edit.php`, `bulk-edit.blade.php`.
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun (`Base*`, `RealisationTacheRoute.php` et vues de base portaient intact le lock V1 `ESSARRAJ Fouad` ; `RealisationTacheExport`, `RealisationTacheImport` et `RealisationTacheSeeder` sont des stubs vides).

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Filtres & Scope :** Porter `RealisationTacheFilterTrait` et les filtres `ViewState` / `situation_pedagogique` / `custom_etats` vers `StatelessQueryTrait`, `initFieldsFilterable()`, `$uiContext` et `UrlQuerySync` (avec maintien des paramètres PascalCase pour les liens widgets).
- **Statistiques & Vues :** Adapter `getIndexStats()`, la vue `table-evaluation` (rôle évaluateur), `custom/_index.blade.php` (pills de situations sans `<x-guide-aide-button />` dupliqué) et les actions custom (`livrablesRealisations`).
- **Relations `EditHasMany` / Parents :** Vérifier la compatibilité avec les parents encore en V1 (`RealisationProjet`, `Tache`, etc.) et activer `use V1CompatibilityTrait;` si nécessaire.
- **Champs inline, `dataCalcul` & modales :** Porter les `5` vues `custom/fields/*`, les `4` vues `custom/forms/*`, `RealisationTacheRequest`, `RealisationTacheController` et `RealisationTacheRoute.custom.php` sur `Base3Service`, `CrudController`, `gapp-ui` (`dataGrid`, `entityFormModal`, `iziModal`, `.editable-cell`).
