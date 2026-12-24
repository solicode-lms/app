# Cadre Gapp CRUD V3 (`Base3Service` + `gapp-ui` Alpine.js)

Mini-framework réactif V3 utilisé par les nouveaux CRUD et les modules migrés (`PkgBlog`, `PkgWidgets`, etc.).

## 1. Backend V3 (`// Gapp v3`)
- Service basé sur `Base3Service` (`StatelessQueryTrait`, `StatsTrait`, `$inlineEditableFields`, `getIndexStats()`, `getViewTypes()`).
- Contrôleur basé sur `CrudController extends Admin3Controller` (`JsonCrudControllerTrait`, `PollingTraitementController`).
- Zéro `ViewState`, `SessionState` ou `ContextState`.

## 2. Frontend V3 (`{{-- Gapp v3 --}}` & `resources/js/gapp-ui/`)
- 5 vues actives (`index`, `_index`, `_table`, `_fields`, `_show`) sous `AdminLTE V3` (`layouts.admin-v3`) + `custom/` réduit à `@extends(...)`.
- Composants Alpine.js génériques (`dataGrid`, `entityFormModal`, `entityDetailModal`, `InlineCellEditor`, `TraitementPoller`) isolés par `channel` avec pile `iziModal` multi-niveaux.
