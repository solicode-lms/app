# Manifeste d'Archive V1 : `PkgAutorisation / Role`

- **Date d'archivage :** `2026-12-25 15:12`
- **Entité cible :** `modules/PkgAutorisation/Models/Role.php`
- **Archive :** `_archive/v1/PkgAutorisation/Role/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Langue :**
  - `Models/Role.php` (étend `Spatie\Permission\Models\Role`, traits `HasReference`, `HasDynamicContext`, `$fillable`, `8` constantes `ADMIN_ROLE` à `CHERCHEUR_ROLE`, `__toString()`, `generateReference()`).
  - `Controllers/RoleController.php` (`create()`, `store()`, `edit()`, `update()`, `syncFeaturesAndUsers()` avec chargement `SysModule::with(['featureDomains.features'])`, `$this->contextState->set('role_id', $id)`).
  - `Database/Seeders/RoleSeeder.php` (surcharge `run()` : n'appelle pas `seedFromCsv()` car exécuté par `UserSeeder`, appelle `$this->addDefaultControllerDomainFeatures()`).
  - `resources/lang/fr/role.php` (libellés FR + noms de rôles `root`, `gapp`, `admin`, `formateur`, `apprenant`, `admin-formateur`, `evaluateur`, `surveillant-general`, `chercheur`).
- **Vues `custom/` & vues sans lock :**
  - `resources/views/role/_fields.blade.php` (fichier MANUAL sans lock `ESSARRAJ Fouad`, `7` lignes : `@section('role-form') @show`).
  - `resources/views/role/custom/_fields.blade.php` (`154` lignes : sélecteur `users[]` Select2 + accordéon `#features-list` par `SysModule` -> `featureDomains` -> `features` pour cocher les permissions par fonctionnalité).
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - `resources/views/role/_fields.blade.php` (sans lock `ESSARRAJ Fouad`, transformé en conteneur `@section('role-form')`). Les `8` fichiers PHP `Base/` + `RoleRoute.php` et les autres vues de base avaient le lock intact.

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Héritage Spatie & `BaseRole` :** `Role.php` étend `Spatie\Permission\Models\Role` (pas `BaseRole`). Conserver toutes les constantes (`ADMIN_ROLE`, etc.), `$fillable`, `HasReference` et vérifier les relations/traits attendus par `BaseRoleService` V3.
- **Sélecteur de fonctionnalités (`RoleController` + `custom/_fields.blade.php`) :** Porter `create` / `edit` / `store` / `update` / `syncFeaturesAndUsers` sur `CrudController` / V3 (réponse JSON V3 attendue par `entityFormModal`, pas de `ContextState`, pas de `<form>` imbriqué dans `custom/_fields.blade.php`, et charger `$sysModules` / `$users` via `dataForCreateView` / `dataForEditView` ou `RoleService`).
- **Relations `EditHasMany` / Parents :** `Core::MenuItem` et `PkgWidgets::RoleWidget` peuvent référencer `Role` (`MenuItem` est déjà V3 ; vérifier si `RoleWidget` ou d'autres entités encore V1 appellent `RoleService`, et activer `V1CompatibilityTrait` si besoin).
- **Langue & Seeder :** Vérifier `resources/lang/fr/role.php` et `Database/Seeders/RoleSeeder.php` après `-i`.
