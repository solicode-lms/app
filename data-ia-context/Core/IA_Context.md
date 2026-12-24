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
- **Multi-rôles UI & Menus par Rôle (`T-005` + `T-028` + `T-029`) :** `ActiveRoleService` (`user_package_parametres` clé `active_role`, `withUiScope()` dans `AppServiceProvider`), `ActiveRoleController` (`POST /admin/active-role`), `MenuRegistry` (`hasExplicitDefinition()`, `forRole()`, `apprenantMenu()` à `4` entrées alignées avec `left-navbar.blade.php`) + `MenuItemService` extends `BaseMenuItemService` (`syncFromCode(?Role)`, `generateForRole()`, `resetRoleFromCode()`, activation automatique du parent inactif, `serializeItem()` JSON string `route_params`, `getSidebarTreeForUser()`), et `MenuItem` généré en V3 natif (`gapp make:crud MenuItem . -i`, version `0.4.0` `[v3]` dans `modules/Core/.gapp.json`) avec `3` groupes natifs (`viewFormGroups` : *Rôle et structure*, *Affichage et statut*, *Navigation et droits*), boutons inline `[Oui]` `[Non]`, `Bulk Edit` fonctionnel et surcharge minimale `custom/_index.blade.php` pour les `2` actions par rôle (`#btn-update-role-menus` « Mettre à jour les écrans », `#btn-reset-menu-for-role` « Rétablir le menu d'origine »).
- **Spinner AJAX & Ergonomie Inline (`T-029`) :** `.gapp-loading-overlay` (`resources/css/admin.css`, `pointer-events: none`, pastille discrète en haut à droite) et `dataGrid.js` corrigés pour permettre l'enchaînement immédiat des éditions inline sans bloquer l'écran.
- **Guides Utilisateurs & Bouton `?` Contextuel (`T-021`, `BDD-N0`) :** `7` dossiers par rôle (`33` fichiers d'étapes chronologiques `resources/guides/<role>/<NN>-<etape>.md`, dont `5` fichiers `admin` 100 % non techniques avec `05-gestion-menus.md` : `formateur`, `apprenant`, `admin-formateur`, `surveillant-general`, `chercheur`, `admin`, `evaluateur`), `GuideService` (`AVAILABLE_GUIDES`, `loadGuideSteps()`, RBAC via `ActiveRoleService`, `resolveContextForRoute()` avec priorité écran > rôle fixe en multi-rôles, `menuItems.` -> `gestion-menus`, `viewType`/`apprenant_id`, `PACKAGE_ANCHOR_MAP` et recherche d'ancre widget), `GuideController` (`core.guides.show` / `core.guides.index`, `@DynamicPermissionIgnore`), `<x-guide-aide-button />` (`guide-aide-button.blade.php`, icône `?` seule sans texte avec `title` + `aria-label`), `_guide_modal.blade.php` (bascule `Étape courante` / `Workflow complet` + `Précédent` / `Suivant`) et liens cliquables `Ancre guide` dans `_literacy_box.blade.php`.
- **Règle d'instanciation `Core/Services/` :** `BaseCoreServiceProvider::register()` instancie les services sans arguments (`new $class()`), donc toute dépendance injectée en constructeur doit être nullable (`?Service $s = null`) avec repli `app(...)`.

## 4. À Compléter via `ia-context-dev`
- Exécuter `/ia-context-dev` sur `Core` pour détailler `database.md` et `ui-et-parametrage.md`.
