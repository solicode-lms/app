# Issue Gapp : Compatibilité V1 ↔ V3, `OwnedByUser`, `SysColor` & `.select2Color`

- **Statut :** open
- **Date et heure :** 2026-12-05 20:18
- **Issue précédente :** [3.issue-gapp-2026-12-05-17h50.md](./issues_closed/3.issue-gapp-2026-12-05-17h50.md)

## 1. Compatibilité V1 ↔ V3 (`EditHasMany` & `Show`)

- **Pont PHP V1 → V3 :** [Base3Service.php](../Core/Services/Base3Service.php) (`// Gapp v3`) intègre [V1CompatibilityTrait.php](../Core/Services/Traits/V1CompatibilityTrait.php) (`prepareDataForIndexView()`, `getTableRefreshInterval()`, `__call()`) pour répondre aux contrôleurs V1 (exemple : [BaseProjetController.php](../PkgCreationProjet/Controllers/Base/BaseProjetController.php)).
- **Vue `_index.blade.php` V3 en contexte V1 :** [resource/_index.blade.php](../PkgCreationProjet/resources/views/resource/_index.blade.php) et [etatRealisationTache/_index.blade.php](../PkgRealisationTache/resources/views/etatRealisationTache/_index.blade.php) isolent le pont V1 dans un bloc `START/END`.
- **Layout & JS hybride :** [admin.blade.php](../../resources/views/layouts/admin.blade.php), [admin.js](../../resources/js/admin.js), [ModalUI.js](../../resources/js/crud/components/ModalUI.js), [IziModalAdapter.js](../../resources/js/gapp-ui/core/IziModalAdapter.js) et [dataGrid.js](../../resources/js/gapp-ui/alpine/dataGrid.js).
- **Validation :** [ProjetEditHasManyV3CompatTest.php](../../tests/Feature/PkgCreationProjet/Projet/ProjetEditHasManyV3CompatTest.php).

## 2. Génération V3 : `OwnedByUser`, Badges `SysColor` & `.select2Color`

- **`OwnedByUser` stateless :** [Base3Service.php](../Core/Services/Base3Service.php) (`shouldScopeByOwnership()`, `applyOwnershipScope()`, `getOwnedDefaultValues()`), [StatelessQueryTrait.php](../Core/Services/Traits/StatelessQueryTrait.php) et [CrudController.php](../Core/Controllers/Base/CrudController.php) filtrent les listes/stats/filtres hors admin, transmettent `ownedDefaults` + `lockedFields` à [dataGrid.js](../../resources/js/gapp-ui/alpine/dataGrid.js) et [entityFormModal.js](../../resources/js/gapp-ui/alpine/entityFormModal.js), et forcent le propriétaire dans `handleStore()`.
- **Badges `SysColor` :** [Base3Service.php](../Core/Services/Base3Service.php) (`serializeItem()` et `resolveInlineSelectOptions()`) émet `sysColor_hex` et `<relation>_color` ; les vues `_table` et `_show` ([etatRealisationTache/_table.blade.php](../PkgRealisationTache/resources/views/etatRealisationTache/_table.blade.php), [etatRealisationTache/_show.blade.php](../PkgRealisationTache/resources/views/etatRealisationTache/_show.blade.php), [sysColor/_table.blade.php](../Core/resources/views/sysColor/_table.blade.php)) rendent un badge coloré dynamique.
- **Sélecteur `.select2Color` (`SysColor` & `ManyToOne` associés) :** [Select2Adapter.js](../../resources/js/gapp-ui/core/Select2Adapter.js) et [FilterTrait.php](../Core/Services/Traits/FilterTrait.php) affichent les bordures couleur sur `.select2Color` et toute `<option data-color="...">` (exemple : `sys_color_id` et `workflow_tache_id` dans [etatRealisationTache/_fields.blade.php](../PkgRealisationTache/resources/views/etatRealisationTache/_fields.blade.php) et [BaseEtatRealisationTacheController.php](../PkgRealisationTache/Controllers/Base/BaseEtatRealisationTacheController.php)).
- **Validation pilote V3 :** [EtatRealisationTacheV3Test.php](../../tests/Feature/PkgRealisationTache/EtatRealisationTache/EtatRealisationTacheV3Test.php).
