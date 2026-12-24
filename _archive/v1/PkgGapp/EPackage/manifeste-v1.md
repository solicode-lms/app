# Manifeste d'Archive V1 : `PkgGapp / EPackage`

- **Date d'archivage :** `2026-12-24 18:09`
- **Entité cible :** `modules/PkgGapp/Models/EPackage.php`
- **Archive :** `_archive/v1/PkgGapp/EPackage/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Langue :**
  - `Models/EPackage.php` (`$allowReferenceUpdate = false`)
  - `resources/lang/fr/ePackage.php` (libellés traduits personnalisés, écrasés par `-i`)
- **Vues `custom/` & vues supplémentaires non générées :**
  - Aucune vue `custom/` spécifique.
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun.

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Filtres & Scope :** Vérifier `initFieldsFilterable()` et le tri sur `Base3Service`.
- **Statistiques & Vues :** Restaurer `resources/lang/fr/ePackage.php`.
- **Relations `EditHasMany` / Parents :** Enfant `EModel` déjà en V3 (`EditHasMany` présent dans `_fields.blade.php`).
- **Champs inline, `dataCalcul` & modales :** Porter `$allowReferenceUpdate = false` dans `Models/EPackage.php`.
