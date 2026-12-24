# Manifeste d'Archive V1 : `PkgGapp / EMetadataDefinition`

- **Date d'archivage :** `2026-12-24 18:06`
- **Entité cible :** `modules/PkgGapp/Models/EMetadataDefinition.php`
- **Archive :** `_archive/v1/PkgGapp/EMetadataDefinition/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Langue :**
  - `Models/EMetadataDefinition.php` (`$allowReferenceUpdate = false`, `generateReference()`)
  - `Services/EMetadataDefinitionService.php` (`use GappCommands`, `create()` avec `metaExport()`, `update()` avec régénération de `reference` sur `isDirty('name')` et `metaExport()`)
  - `resources/lang/fr/eMetadataDefinition.php` (libellés traduits personnalisés, écrasés par `-i`)
- **Vues `custom/` & vues supplémentaires non générées :**
  - Aucune vue `custom/` spécifique.
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun.

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Filtres & Scope :** Vérifier `initFieldsFilterable()` et le tri sur `Base3Service`.
- **Statistiques & Vues :** Restaurer `resources/lang/fr/eMetadataDefinition.php`.
- **Relations `EditHasMany` / Parents :** Enfant `EMetadatum` déjà en V3 (`EditHasMany` présent dans `_fields.blade.php`).
- **Champs inline, `dataCalcul` & modales :** Porter `EMetadataDefinitionService::create()` et `update()` (`metaExport()`, mise à jour de `reference` si `name` change) sur `Base3Service`.
