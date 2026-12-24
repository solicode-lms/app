# Manifeste d'Archive V1 : `PkgGapp / EModel`

- **Date d'archivage :** `2026-12-24 18:08`
- **Entité cible :** `modules/PkgGapp/Models/EModel.php`
- **Archive :** `_archive/v1/PkgGapp/EModel/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Langue :**
  - `Models/EModel.php` (`$allowReferenceUpdate = false`, `$with = ['ePackage']`, `getIcone()`)
  - `resources/lang/fr/eModel.php` (libellés traduits personnalisés, écrasés par `-i`)
- **Vues `custom/` & vues supplémentaires non générées :**
  - Aucune vue `custom/` spécifique.
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun.

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Filtres & Scope :** Vérifier `initFieldsFilterable()` et le tri sur `Base3Service`.
- **Statistiques & Vues :** Restaurer `resources/lang/fr/eModel.php`.
- **Relations `EditHasMany` / Parents :**
  - Enfants `EDataField` et `EMetadatum` déjà en V3 (`EditHasMany` présent dans `_fields.blade.php`).
  - `EModel` est aussi appelé en `EditHasMany` dans `EPackage`.
- **Champs inline, `dataCalcul` & modales :** Porter `$allowReferenceUpdate = false`, `$with` et `getIcone()` dans `Models/EModel.php`.
