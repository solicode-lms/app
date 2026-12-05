# Issue Gapp : Compatibilité V1 ↔ V3 pour `EditHasMany` & `Show`

- **Statut :** open
- **Date et heure :** 2026-12-05 19:25
- **Issue précédente :** [3.issue-gapp-2026-12-05-17h50.md](./issues_closed/3.issue-gapp-2026-12-05-17h50.md)

## Évolution à intégrer dans le générateur Gapp V3

- **Pont PHP V1 → V3 :** [Base3Service.php](../Core/Services/Base3Service.php) (`// Gapp v3`) intègre [V1CompatibilityTrait.php](../Core/Services/Traits/V1CompatibilityTrait.php) (`prepareDataForIndexView()`, `getTableRefreshInterval()`, `__call()`) pour répondre aux contrôleurs V1 (exemple : [BaseProjetController.php](../PkgCreationProjet/Controllers/Base/BaseProjetController.php)).
- **Vue `_index.blade.php` V3 en contexte V1 :** [resource/_index.blade.php](../PkgCreationProjet/resources/views/resource/_index.blade.php) (`{{-- Gapp v3 --}}`) résout `$channel` via `$contextKey`, `$scope` (`$resource_scope`), `$initialData`, `$permissions`, `$includeModals` et les relations parentes (`$resource_relationData`).
- **Layout & JS hybride :** [admin.blade.php](../../resources/views/layouts/admin.blade.php), [admin.js](../../resources/js/admin.js), [ModalUI.js](../../resources/js/crud/components/ModalUI.js), [IziModalAdapter.js](../../resources/js/gapp-ui/core/IziModalAdapter.js) et [dataGrid.js](../../resources/js/gapp-ui/alpine/dataGrid.js) assurent l'exécution d'Alpine/iziModal sur le socle V1.
- **Validation :** [ProjetEditHasManyV3CompatTest.php](../../tests/Feature/PkgCreationProjet/Projet/ProjetEditHasManyV3CompatTest.php).
