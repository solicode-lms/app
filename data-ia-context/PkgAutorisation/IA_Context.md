# `PkgAutorisation` — Contexte IA

## 1. Mission & Périmètre
Gestion de l'authentification, des comptes utilisateurs (`User`), des profils (`Profile`), des rôles et des permissions Spatie (`root`, `admin`, `surveillant-general`, `formateur`, `admin-formateur`, `evaluateur`, `apprenant`, `gapp`, `chercheur`).

## 2. Entités & Liens Inter-Packages
- **Modèles (`modules/PkgAutorisation/Models/`) :**
  - `User` (`extends BaseUser` avec `Authenticatable`, `Authorizable`, `CanResetPassword`, `HasRoles`, création auto du `Profile` dans `boot()`).
  - `Profile` (`extends BaseProfile`, `isOwnedByUser = true` sur `user`, `__toString()` via `$user->email`).
  - `Role` (`extends Spatie\Permission\Models\Role` avec `HasFactory`, `HasReference`, `HasDynamicContext`, `BaseModelTrait`, `HasDynamicAttributes` ; relations `users()` via `morphedByMany` sur `model_has_roles`, `widgets()`, `menuItems()`, `permissions()`).
  - `Permission` (`extends Spatie\Permission\Models\Permission`, mêmes traits que `Role`, relations `sysController()`, alias `controller()`, `features()`, `roles()`).
- **Constantes de rôles (`Role.php` & `roles.csv`) :** `ADMIN_ROLE`, `ADMIN_FORMATEUR_ROLE`, `FORMATEUR_ROLE`, `EVALUATEUR_ROLE`, `SURVEILLANT_GENERAL_ROLE` (`surveillant-general`), `GAPP_ROLE`, `APPRENANT_ROLE`, `CHERCHEUR_ROLE`. Le rôle super-administrateur technique est `root`.
- **Liens principaux :** `User` est lié à `PkgFormation::Formateur` (onglet V3 `formateurs`), `PkgApprenants::Apprenant`, `PkgEvaluateurs::Evaluateur`, `PkgWidgets::WidgetUtilisateur` et `PkgTableauBord::LogActiviteFormateur`. `Role` est lié au pivot `role_widget` *(PkgWidgets)* et `Core::MenuItem` (onglet V3 `menuItems`).

## 3. Cadres & Architecture UI (100 % V3)
- **Migration V3 complète (`Base3Service` + `CrudController` + `gapp-ui`) :** `User`, `Role`, `Permission` et `Profile` sont en V3 (`generationMode: full_crud`), complétés par la matrice **Droits & Permissions par Acteur** (`roles/permissions-matrix`).
- **Détails UI et paramétrage :** voir [ui-et-parametrage.md](./ui-et-parametrage.md).
- **Cas d'utilisation :** voir [use-cases.md](./use-cases.md).

## 4. Mécanismes Réutilisables & Sécurité
- **Création synchronisée :** `UserService` est consommé par `FormateurService`, `ApprenantService` et `EvaluateurService` (`create()`, `initPassword()`, `getUserContext()`).
- **Mot de passe & Profil :** `UserService::serializeItem()` masque `password` / `remember_token` ; `ProfileService::update()` vérifie `old_password`, interdit `'12345678'` et l'identique, hache le mot de passe et réinitialise `must_change_password = false`.
- **Accès temporaire Root (One-Time Token, TTL 20 s) :** `POST users/{id}/impersonation-link` + `GET /impersonate/{token}` (`Cache::pull()`, `impersonated_by_id`, contournement `must_change_password`, bandeau `_impersonation_banner`).
- **Redirection `must_change_password` (`CheckDynamicPermission`) :** redirige vers `profiles.index` avec `?modal=edit&id=<profile_id>` (garde sûre si `profile` est null).

## 5. Vérification & Tests
- **Suites Feature :**
  - `tests/Feature/PkgAutorisation/RootImpersonationTest.php`
  - `tests/Feature/PkgAutorisation/Mvp/RolePermissionTest.php`
  - `tests/Feature/PkgAutorisation/Mvp/ProfilePasswordScopeTest.php`
  - `tests/Feature/Core/MenuItemByRoleTest.php`
