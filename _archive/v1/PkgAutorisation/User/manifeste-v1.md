# Manifeste d'Archive V1 : `PkgAutorisation / User`

- **Date d'archivage :** `2026-12-24 10:55`
- **Entité cible :** `modules/PkgAutorisation/Models/User.php`
- **Archive :** `_archive/v1/PkgAutorisation/User/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Seeders :**
  - `Models/User.php` (`extends Authenticatable`, traits `HasFactory`, `HasRoles`, `HasReference`, `HasDynamicContext`, constantes `ADMIN`/`MEMBRE`/`FORMATEUR`, relations `HasOne`/`HasMany`, `getUsersContext()`, `boot()` créant `profile`, `__toString()`, `generateReference()`)
  - `Services/UserService.php` (`$index_with_relations = ['roles']`, `initPassword(int $userId)`, `getUserContext()`)
  - `Database/Seeders/UserSeeder.php` (`seedFromCsv()` avec `RoleSeeder`, `SysModuleSeeder` et `users.csv`)
- **Traductions sans verrou (`is_custom: true`) :**
  - `resources/lang/fr/user.php` (libellés français : `Utilisateur`, `Utilisateurs`, `Nom`, `E-mail`, `E-mail vérifié à`, `Mot de passe`, `Jeton de rappel`)
- **Fichiers `custom/` & enfants vides non archivés (zéro code spécifique) :**
  - `Controllers/UserController.php`, `App/Requests/UserRequest.php`, `App/Exports/UserExport.php`, `App/Imports/UserImport.php` (classes vides)
  - `resources/views/user/custom/*.blade.php` (`9` stubs `@extends(...)` sur 1 ligne sans surcharge)
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun (tous les fichiers `Base/` et `Routes/UserRoute.php` portent le marqueur `ESSARRAJ Fouad` intact sans surcharge manuelle développeur).

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Filtres & Scope :** aucun filtre V1 custom dans `UserService` (`fieldsFilterable` vide).
- **Statistiques & Vues :** action secondaire `initPassword` générée via `entityActions` (`users_entityActions`) et méthode métier `UserService::initPassword(int $userId)` (hachage `"12345678"`, `must_change_password = true`, message service).
- **Relations `EditHasMany` / Parents :** `User` a `editHasMany = 1` dans les métadonnées pour `formateurs` (V3), `apprenants` (V1), `profiles` (V1), `evaluateurs` (V1), `bordereaux_officiels` (V1), `notifications` (V1) et `user_package_parametres`. `FormateurService` et `ApprenantService` appellent aussi `UserService` : vérifier la nécessité de `use V1CompatibilityTrait;` dans `UserService.php` tant que des entités liées restent en V1.
- **Modèle `User.php` & `UserService.php` :** `gapp make:crud User . -i` peut écraser ou réinitialiser les fichiers sans verrou ou traduits (`lang/fr/user.php`, `UserService.php`, `UserSeeder.php`, `User.php`) : restaurer/adapter la logique métier depuis `_archive/v1/PkgAutorisation/User/` sur `Base3Service` (`$index_with_relations = ['roles']`, `initPassword()`, `getUserContext()`) et conserver `UserSeeder` + `lang/fr/user.php`.
