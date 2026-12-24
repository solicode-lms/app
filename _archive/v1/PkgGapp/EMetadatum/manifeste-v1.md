# Manifeste d'Archive V1 : `PkgGapp / EMetadatum`

- **Date d'archivage :** `2026-12-24 18:05`
- **Entité cible :** `modules/PkgGapp/Models/EMetadatum.php`
- **Archive :** `_archive/v1/PkgGapp/EMetadatum/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Langue :**
  - `Models/EMetadatum.php` (`$allowReferenceUpdate = false`, `$with = ['eModel', 'eDataField', 'eMetadataDefinition']`, `generateReference()`, `getValue()`, `__toString()`)
  - `Services/EMetadatumService.php` (`use GappCommands`, `dataCalcul()` avec `default_value` JSON, `create()` et `update()` qui appellent `updateGappCrud()`)
  - `resources/lang/fr/eMetadatum.php` (libellés traduits personnalisés, écrasés par `-i`)
- **Vues `custom/` & vues supplémentaires non générées :**
  - `resources/views/eMetadatum/custom/fields/eMetadataDefinition.blade.php` (affiche `{{ $entity->eMetadataDefinition }} : {{ $entity->getValue() }}`)
- **Fichiers normalement verrouillés ayant été modifiés ou contenant un bloc spécifique V1 :**
  - `resources/views/eMetadatum/_fields.blade.php` (contient le bloc JavaScript `window.dynamicFieldVisibilityTreatments` pour masquer ou afficher les champs `value_*` selon `e_metadata_definition_id.type`)

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Filtres & Scope :** Vérifier `initFieldsFilterable()` et le tri dans `EMetadatumService` sur `Base3Service`.
- **Statistiques & Vues :** Restaurer les traductions de `resources/lang/fr/eMetadatum.php`.
- **Relations `EditHasMany` / Parents :** Feuille sans `EditHasMany` ; mais `EMetadatum` est appelé en `EditHasMany` dans `EDataField`, `EMetadataDefinition` et `EModel`.
- **Champs inline, `dataCalcul` & modales :**
  - Porter `EMetadatumService::dataCalcul()`, `create()` et `update()` (`GappCommands::updateGappCrud()`).
  - Porter `custom/fields/eMetadataDefinition.blade.php` et le comportement `dynamicFieldVisibility` dans `custom/_fields.blade.php` (ou selon l'architecture V3) sans `viewState` / `sessionState` / `contextState`.
