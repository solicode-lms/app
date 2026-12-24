# `PkgAutorisation` — Contexte IA

## 1. Mission & Périmètre
Gestion de l'authentification, des comptes utilisateurs (`User`), des profils (`Profile`), des rôles et des permissions Spatie (`root`, `admin`, `surveillant-general`, `formateur`, `admin-formateur`, `evaluateur`, `apprenant`, `gapp`, `chercheur`).

## 2. Entités & Liens Inter-Packages
- **Modèles (`modules/PkgAutorisation/Models/`) :**
  - `User` (`extends BaseUser` avec contrats `Authenticatable`, `Authorizable`, `CanResetPassword` et trait `HasRoles`, constantes `ADMIN`, `MEMBRE`, `FORMATEUR`, création auto du `Profile` dans `boot()`).
  - `Profile`, `Role`, `Permission`.
- **Constantes de rôles (`Role.php` & `roles.csv`) :** `ADMIN_ROLE`, `ADMIN_FORMATEUR_ROLE`, `FORMATEUR_ROLE`, `EVALUATEUR_ROLE`, `SURVEILLANT_GENERAL_ROLE` (`surveillant-general`), `GAPP_ROLE`, `APPRENANT_ROLE`, `CHERCHEUR_ROLE`. Le rôle super-administrateur technique est `root`.
- **Liens principaux :** `User` est lié à `PkgFormation::Formateur` (onglet V3 `formateurs`), `PkgApprenants::Apprenant`, `PkgEvaluateurs::Evaluateur`, `PkgWidgets::WidgetUtilisateur` et `PkgTableauBord::LogActiviteFormateur`. `Role` est lié au pivot `role_widget` *(PkgWidgets)*.

## 3. Cadres & Architecture UI
- **`User` (CRUD V3 hybride avec cohabitation V1) :**
  - `UserService` étend `BaseUserService` (`Base3Service` + `V1CompatibilityTrait`).
  - `UserController` étend `BaseUserController` (`CrudController`) ; expose `permissions.initPassword` et `permissions.impersonate`.
  - Filtre stateless `role_id` (`ManyToMany`) et statistiques de répartition par rôle (`getIndexStats()`).
  - Surcharges dans `modules/PkgAutorisation/resources/views/user/custom/` (`_index`, `_table`, `_fields`) : mot de passe optionnel en édition, onglet `Formateur` V3, action AJAX `initPassword`, modale Root « Lien temporaire (20 s) ».
- **`Profile`, `Role`, `Permission` :** restent en cadre V1 (`cadre-gapp-crud-v1`).

## 4. Mécanismes Réutilisables & Sécurité
- **Création synchronisée :** `UserService` est consommé par `FormateurService`, `ApprenantService` et `EvaluateurService` (`create()`, `initPassword()`, `getUserContext()`).
- **Mot de passe protégé :** `UserService::serializeItem()` masque `password` et `remember_token` ; `UserRequest` et `UserService::update()` conservent le mot de passe existant si le champ est vide.
- **Accès temporaire Root (One-Time Token, TTL 20 s) :**
  - Activation via `config('app.allow_root_impersonation')` (`ALLOW_ROOT_IMPERSONATION`, actif par défaut hors production).
  - `POST /admin/PkgAutorisation/users/{id}/impersonation-link` (`users.impersonationLink`, réservé à `root`, interdit sur soi-même ou un autre `root`) génère un jeton `Str::random(64)` stocké haché (`sha256`) en cache (`impersonation:<hash>`).
  - `GET /impersonate/{token}` (`impersonate.consume`, route publique `throttle:10,1`, exclue des middlewares `auth` / `CheckDynamicPermission` dans `UserController::__construct`) consomme via `Cache::pull()`, ouvre la session cible avec `impersonated_by_id` / `impersonated_by_name`, vide le cache `ActiveRoleService` et journalise en `Log::warning`.
  - `CheckDynamicPermission` ignore la redirection `must_change_password` si `session()->has('impersonated_by_id')`, et les layouts `admin.blade.php` / `admin-v3.blade.php` affichent le bandeau `_impersonation_banner`.

## 5. Vérification & Tests
- **Suite Feature :** `tests/Feature/PkgAutorisation/RootImpersonationTest.php` (CRUD V3 `User`, filtre `role_id`, `initPassword`, sécurité Root, usage unique, expiration 20 s, contournement `must_change_password`).
