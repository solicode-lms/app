# Manifeste d'Archive V1 : `PkgGapp / EDataField`

- **Date d'archivage :** `2026-12-24 18:06`
- **Entité cible :** `modules/PkgGapp/Models/EDataField.php`
- **Archive :** `_archive/v1/PkgGapp/EDataField/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Langue :**
  - `Models/EDataField.php` (`$allowReferenceUpdate = false`, `$with = ['eModel', 'eRelationship']`, `getOrder()`, `generateReference()`, `__toString()`)
  - `Services/EDataFieldService.php` (`use GappCommands`, `create()`, `destroy()`, `defaultSort()`, `update()`, `updateOnlyExistanteAttribute()`, `updateEntityMetadata()`, `updateOrCreateMetadata()`, `reorderMetadataDisplayOrder()`)
  - `Controllers/EDataFieldController.php` (`updateAttributes()` avec `@DynamicPermissionIgnore` et validation `ordre`)
  - `resources/lang/fr/eDataField.php` (libellés traduits personnalisés, écrasés par `-i`)
- **Vues `custom/` & vues supplémentaires non générées :**
  - `resources/views/eDataField/custom/fields/name.blade.php` (résolution de traduction du champ selon `data_type` : `ManyToOne`, `HasMany`, ou champ simple)
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun.

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Filtres & Scope :** Porter `defaultSort($query)` (`orderBy('displayOrder', 'asc')`) et vérifier `initFieldsFilterable()` sur `Base3Service`.
- **Statistiques & Vues :** Restaurer `resources/lang/fr/eDataField.php`.
- **Relations `EditHasMany` / Parents :**
  - Enfant `EMetadatum` déjà en V3 (`EditHasMany` présent dans `_fields.blade.php`).
  - `EDataField` est aussi appelé en `EditHasMany` dans `ERelationship` et `EModel`.
- **Champs inline, `dataCalcul` & modales :**
  - Porter `EDataFieldService` (`GappCommands`, `metaSeedByDataFieldReference`, `metaExport`, `updateGappCrud`, `reorderMetadataDisplayOrder`, `updateEntityMetadata`) et `EDataFieldController::updateAttributes()` sur `CrudController` / `Base3Service`.
  - Adapter `custom/fields/name.blade.php` en V3 (`$entity`).
