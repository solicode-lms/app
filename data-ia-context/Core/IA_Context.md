# `Core` — Contexte IA

## 1. Mission & Périmètre
Socle technique universel partagé par tous les packages de Solicode LMS : classes de base V1 et V3, contrôleurs abstraits, gestion d'exceptions (`BlException`), états de vue (`ViewState`), requêtes stateless (`StatelessQueryTrait`), traitement asynchrone (`JobManager`) et métadonnées système (`SysModel`, `SysModule`, `Feature`).

## 2. Entités & Composants Clés
- **Modèles système (`modules/Core/Models/`) :** `BaseModel`, `Feature`, `FeatureDomain`, `MenuItem` (`menu_items`, menu dynamique par `role_id`), `SysColor`, `SysController`, `SysModel`, `SysModule`, `UserModelFilter`, `UserPackageParametre`.
- **Socle V1 :** `BaseService`, `AdminController`, `ViewState`, `SessionState`.
- **Socle V3 :** `Base3Service` (`StatsTrait`, `StatelessQueryTrait`), `Admin3Controller`, `CrudController`, `JsonCrudControllerTrait`, `PollingTraitementController`.

## 3. Cadre & Mécanismes Réutilisables
- Porte les cadres communs : [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md), [cadre-gapp-crud-v1](../cadres/gapp-crud-v1/cadre-gapp-crud-v1.md), [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md).
- Porte `JobManager` ➔ [job-manager-polling.md](../resources/job-manager-polling.md).
- **Multi-rôles UI & Menus par Rôle (`T-005` + Simplification Apprenant) :** `ActiveRoleService` (`user_package_parametres` clé `active_role`, `withUiScope()` dans `AppServiceProvider`), `ActiveRoleController` (`POST /admin/active-role`), `MenuRegistry` (`hasExplicitDefinition()`, `forRole()`, `apprenantMenu()` simplifié à `4` entrées : `Tableau de bord`, `Mes Projets`, `Mes Tâches`, `Mes notes et Modules`, alignées avec `left-navbar.blade.php`) + `MenuItemService` (`syncFromCode(?Role)` / `Initialiser` met à jour/désactive uniquement `is_custom = false` tout en protégeant `is_custom = true`, `generateForRole()` / `Découvrir` crée les écrans hors `MenuRegistry` avec `is_active = false` pour les rôles explicites sans doublon de `route_name`, `resetRoleFromCode()` / `Réinitialiser` restaure `MenuRegistry` et désactive le hors-modèle, activation automatique du parent inactif lors de l'activation d'un sous-menu, `getSidebarTreeForUser()`), et `MenuItemController` V3 (`Core::menuItem`, mode `"manual-core"` dans `modules/Core/.gapp.json`).
- **Guides Utilisateurs & `? Aide` Contextuelle (`T-021`, `BDD-N0`) :** `7` dossiers par rôle (`33` fichiers d'étapes chronologiques `resources/guides/<role>/<NN>-<etape>.md`, dont `5` fichiers `admin` avec `05-gestion-menus.md` : `formateur`, `apprenant`, `admin-formateur`, `surveillant-general`, `chercheur`, `admin`, `evaluateur`), `GuideService` (`AVAILABLE_GUIDES`, `loadGuideSteps()`, RBAC via `ActiveRoleService`, `resolveContextForRoute()` avec priorité écran > rôle fixe en multi-rôles, `menuItems.` -> `gestion-menus`, `viewType`/`apprenant_id`, `PACKAGE_ANCHOR_MAP` et recherche d'ancre widget), `GuideController` (`core.guides.show` / `core.guides.index`, `@DynamicPermissionIgnore`), `<x-guide-aide-button />`, `_guide_modal.blade.php` (bascule `Étape courante` / `Workflow complet` + `Précédent` / `Suivant`) et liens cliquables `Ancre guide` dans `_literacy_box.blade.php`.
- **Règle d'instanciation `Core/Services/` :** `BaseCoreServiceProvider::register()` instancie les services sans arguments (`new $class()`), donc toute dépendance injectée en constructeur doit être nullable (`?Service $s = null`) avec repli `app(...)`.

## 4. À Compléter via `ia-context-dev`
- Exécuter `/ia-context-dev` sur `Core` pour détailler `database.md` et `ui-et-parametrage.md`.
