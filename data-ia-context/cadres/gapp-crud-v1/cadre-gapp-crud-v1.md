# Cadre Gapp : CRUD V1 (`TableUI`, `FilterUI` & `ViewState`)

## 1. Socle Technique V1
- **Backend :** `BaseService`, `AdminController`, `ViewStateService` (`setContextKeyIfEmpty()` avant `loadLastFilterIfEmpty()`), `$scopeVariables`.
- **Frontend :** `resources/js/crud/` (`TableUI.js`, `FilterUI.js`, `FormUI.js`, `ModalUI.js`, `CrudModalManager.js`).
- **Vues Blade :** Surcharges dans `modules/Pkg.../resources/views/[model]/custom/` via `@extends(...)` sans modifier les vues verrouillées (`ESSARRAJ Fouad`).

## 2. Paramétrage Récurrent
- **Filtres :** `initFieldsFilterable()` (`generateManyToOneFilter`, `generateManyToManyFilter`, `generateRelationFilter`).
- **Calculs & Dropdowns :** `data-calcule` + `dataCalcul($data)` ; `data-target-dynamic-dropdown` ; `window.crudModalManagersConfig`.
- **Métadonnées Gapp :** `linkAction`, `ownedByUser`, `scopeDataByRole`, `scopeDataInEditContext`, `calculable`.
