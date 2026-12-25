# Manifeste d'Archive V1 : `PkgAutorisation / Permission`

- **Date d'archivage :** `2026-12-25 15:12`
- **Entité cible :** `modules/PkgAutorisation/Models/Permission.php`
- **Archive :** `_archive/v1/PkgAutorisation/Permission/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Langue :**
  - `Models/Permission.php` (étend `Spatie\Permission\Models\Permission`, traits `HasReference`, `HasDynamicContext`, `BaseModelTrait`, relations `sysController()` et `features()`, `__toString()`, `generateReference()`).
  - `Services/PermissionService.php` (`protected array $index_with_relations = ['roles'];`).
  - `resources/lang/fr/permission.php` (sans lock V1, écrasé par `-i` : `singular`, `plural`, `name`, `guard_name`).
- **Vues `custom/` & vues supplémentaires non générées :**
  - Aucune vue custom personnalisée (les `9` fichiers sous `resources/views/permission/custom/` contenaient uniquement `@extends(...)` sur `1` ligne).
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun (`8` fichiers PHP `Base/` + `Routes/PermissionRoute.php` et `9` vues de base portaient tous le verrou `ESSARRAJ Fouad` intact).

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Héritage Spatie & `BasePermission` :** `Permission.php` étend `Spatie\Permission\Models\Permission` (pas `BasePermission`). Vérifier après `make:crud Permission . -i` la compatibilité des relations/traits générés dans `BasePermission` (`roles`, `features`, `sysController`, `HasDynamicContext` vs `StatelessQueryTrait`).
- **Service (`PermissionService`) :** Adapter `PermissionService` sur `BasePermissionService` (`Base3Service`) en conservant `$index_with_relations = ['roles']` (ou `defaultWith`) et activer `V1CompatibilityTrait` si une entité V1 consomme encore `Permission`.
- **Langue (`resources/lang/fr/permission.php`) :** Restaurer les traductions françaises si `-i` les a réinitialisées.
- **Vérifier le scope et les filtres :** `controller_id` (`SysController`), `features` et `roles` selon `Permission` V3 généré.
