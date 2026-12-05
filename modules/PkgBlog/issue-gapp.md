# Issue Gapp : Migration du Générateur V1 vers V3 (`gapp-ui`)

Ce document guide **Gapp** pour migrer la génération CRUD de la **V1** vers la **V3**.
Les fichiers de code ci-dessous servent de référence directe, sans copier leur contenu ici.

---

## 1. Convention de Version & Comparaison V1 / V3

- Remplacer le verrou V1 `Ce fichier est maintenu par ESSARRAJ Fouad` par le verrou V3 `// Gapp v3` (PHP) et `{{-- Gapp v3 --}}` (Blade).
- Dans `modules/PkgBlog`, `Tag` reste un exemple **V1**, alors que `Article` et `Categorie` sont la référence **V3**.
- Pour comparer l'ancien et le nouveau modèle de routes, comparer [TagRoute.php](./Routes/TagRoute.php) (V1) et [ArticleRoute.php](./Routes/ArticleRoute.php) (V3).

---

## 2. Fichiers Supprimés ou Obsolètes en V3

### 2.1. Vues Blade Supprimées par Entité (`Article` et `Categorie`)
Les 8 vues autonomes suivantes sont supprimées en V3 pour chaque entité, car création, édition et détail utilisent des modales `iziModal` :
- `modules/PkgBlog/resources/views/{article,categorie}/create.blade.php` (supprimé)
- `modules/PkgBlog/resources/views/{article,categorie}/edit.blade.php` (supprimé)
- `modules/PkgBlog/resources/views/{article,categorie}/show.blade.php` (supprimé)
- `modules/PkgBlog/resources/views/{article,categorie}/_edit.blade.php` (supprimé)
- `modules/PkgBlog/resources/views/{article,categorie}/custom/create.blade.php` (supprimé)
- `modules/PkgBlog/resources/views/{article,categorie}/custom/edit.blade.php` (supprimé)
- `modules/PkgBlog/resources/views/{article,categorie}/custom/show.blade.php` (supprimé)
- `modules/PkgBlog/resources/views/{article,categorie}/custom/_edit.blade.php` (supprimé)

Le générateur Gapp V3 ne doit plus créer ces 8 fichiers pour les nouvelles entités V3.

### 2.2. Routes V1 Supprimées dans `[Model]Route.php`
Par rapport à [TagRoute.php](./Routes/TagRoute.php), les routes V1 suivantes ne sont plus générées dans [ArticleRoute.php](./Routes/ArticleRoute.php) :
- `getById` (`json/{id}`) : remplacé par `show` JSON.
- `bulkEdit` (`GET`) : remplacé par le mode `bulk` client d'`entityFormModal`.

Les routes inline (`field.meta`, `patchInline`), `dataCalcul` et `updateAttributes` sont conservées et portées en V3 dans [ArticleRoute.php](./Routes/ArticleRoute.php).

### 2.3. Fichiers Socle V1 Obsolètes (À Supprimer Après Migration Globale)
Ces fichiers V1 restent actifs seulement pour les entités non migrées (`Tag`, etc.). Ils deviennent obsolètes quand tout le projet passe en V3 :
- Contrôleur et service V1 : [AdminController.php](../Core/Controllers/Base/AdminController.php), [BaseService.php](../Core/Services/BaseService.php)
- Gestion d'état legacy `*State` : [ViewStateService.php](../Core/Services/ViewStateService.php), [ContextState.php](../Core/Services/ContextState.php), [SessionState.php](../Core/Services/SessionState.php), [VariablesStateServiceProvider.php](../Core/App/Providers/VariablesStateServiceProvider.php)
- Middlewares `*State` : [SetViewStateMiddleware.php](../../app/Http/Middleware/SetViewStateMiddleware.php), [ContextStateMiddleware.php](../../app/Http/Middleware/ContextStateMiddleware.php), [SessionStateMiddleware.php](../../app/Http/Middleware/SessionStateMiddleware.php)
- Layouts et scripts JS V1 : [admin.blade.php](../../resources/views/layouts/admin.blade.php), [admin-v2.blade.php](../../resources/views/layouts/admin-v2.blade.php), [admin.js](../../resources/js/admin.js), [admin2.js](../../resources/js/admin2.js) et le dossier `resources/js/crud/`

---

## 3. Nouveau Socle Core & Frontend V3 (Références)

### 3.1. Socle PHP Core V3 (`modules/Core/`)
- Contrôleurs de base : [Admin3Controller.php](../Core/Controllers/Base/Admin3Controller.php), [CrudController.php](../Core/Controllers/Base/CrudController.php) (inclut `fieldMeta`, `patchInline`, `dataCalcul`, `updateAttributes`), [PollingTraitementController.php](../Core/Controllers/PollingTraitementController.php)
- Trait contrôleur JSON : [JsonCrudControllerTrait.php](../Core/Controllers/Traits/JsonCrudControllerTrait.php) (inclut `BulkEditJob` et `traitement_token`)
- Service de base et trait stateless : [Base3Service.php](../Core/Services/Base3Service.php) (inclut `StatsTrait`, `computeFieldMeta`, `bulkUpdateJob`, `dataCalcul`, `getViewTypes`), [StatelessQueryTrait.php](../Core/Services/Traits/StatelessQueryTrait.php)
- Providers V3 : [ViewServiceProvider.php](../Core/App/Providers/ViewServiceProvider.php), [ModuleViewFallbackProvider.php](../Core/App/Providers/ModuleViewFallbackProvider.php)

### 3.2. Socle Frontend V3 (`resources/` & Vite)
- Layouts V3 : [admin-v3.blade.php](../../resources/views/layouts/admin-v3.blade.php), [sidebar.blade.php](../../resources/views/layouts/sidebar.blade.php)
- Entrée JS & registre Alpine : [admin-v3.js](../../resources/js/admin-v3.js), [registerAlpineCrud.js](../../resources/js/gapp-ui/registerAlpineCrud.js)
- Composants Alpine `gapp-ui` : [dataGrid.js](../../resources/js/gapp-ui/alpine/dataGrid.js) (inclut édition inline, stats avec `...`, filtres dynamiques/cascades et `viewTypes`), [entityFormModal.js](../../resources/js/gapp-ui/alpine/entityFormModal.js) (inclut `editableFields`, `dataCalcul`, `editOnFullScreen`), [entityDetailModal.js](../../resources/js/gapp-ui/alpine/entityDetailModal.js)
- Adaptateurs `gapp-ui/core` : [HttpClient.js](../../resources/js/gapp-ui/core/HttpClient.js), [InlineCellEditor.js](../../resources/js/gapp-ui/core/InlineCellEditor.js), [TraitementPoller.js](../../resources/js/gapp-ui/core/TraitementPoller.js), [IziModalAdapter.js](../../resources/js/gapp-ui/core/IziModalAdapter.js), [Notifier.js](../../resources/js/gapp-ui/core/Notifier.js), [UrlQuerySync.js](../../resources/js/gapp-ui/core/UrlQuerySync.js), [Select2Adapter.js](../../resources/js/gapp-ui/core/Select2Adapter.js), [DateTimeAdapter.js](../../resources/js/gapp-ui/core/DateTimeAdapter.js), [RichTextAdapter.js](../../resources/js/gapp-ui/core/RichTextAdapter.js)
- Styles et build : [admin.css](../../resources/css/admin.css), [vite.config.js](../../vite.config.js), [package.json](../../package.json)

---

## 4. Structure Cible d'une Entité Générée en V3 (`Article`)

Gapp doit générer la structure suivante pour chaque entité V3, en prenant `Article` comme modèle exact :

### 4.1. Couche Métier, Contrôleur, Modèle & Support (`// Gapp v3`)
- Modèle de base et modèle enfant : [BaseArticle.php](./Models/Base/BaseArticle.php), [Article.php](./Models/Article.php)
- Service de base généré et service enfant : [BaseArticleService.php](./Services/Base/BaseArticleService.php), [ArticleService.php](./Services/ArticleService.php)
- Contrôleur de base généré et contrôleur enfant : [BaseArticleController.php](./Controllers/Base/BaseArticleController.php), [ArticleController.php](./Controllers/ArticleController.php)
- Routes V3 : [ArticleRoute.php](./Routes/ArticleRoute.php)
- Validation, Export, Import, Seeder et Langue : [BaseArticleRequest.php](./App/Requests/Base/BaseArticleRequest.php), [BaseArticleExport.php](./App/Exports/Base/BaseArticleExport.php), [BaseArticleImport.php](./App/Imports/Base/BaseArticleImport.php), [BaseArticleSeeder.php](./Database/Seeders/Base/BaseArticleSeeder.php), [article.php](./resources/lang/fr/article.php)

### 4.2. Couche Vues Blade V3 (`{{-- Gapp v3 --}}` et `custom/` Minimal)
Les 5 vues de base contiennent le code V3 avec `@section(...) ... @show` :
- [index.blade.php](./resources/views/article/index.blade.php)
- [_index.blade.php](./resources/views/article/_index.blade.php)
- [_table.blade.php](./resources/views/article/_table.blade.php)
- [_fields.blade.php](./resources/views/article/_fields.blade.php)
- [_show.blade.php](./resources/views/article/_show.blade.php)

Les 5 vues `custom/` contiennent uniquement une ligne `@extends(...)` pour les surcharges développeur :
- [custom/index.blade.php](./resources/views/article/custom/index.blade.php)
- [custom/_index.blade.php](./resources/views/article/custom/_index.blade.php)
- [custom/_table.blade.php](./resources/views/article/custom/_table.blade.php)
- [custom/_fields.blade.php](./resources/views/article/custom/_fields.blade.php)
- [custom/_show.blade.php](./resources/views/article/custom/_show.blade.php)

---

## 5. Cas `edit_has_many` Parent / Enfant (`Categorie` vers `Article`)

Lorsqu'une entité parente embarque un sous-CRUD éditable, Gapp doit générer le parent et l'enfant en V3 :
- Modèle, validation, export, import, seeder et langue parent (`// Gapp v3`) : [BaseCategorie.php](./Models/Base/BaseCategorie.php), [Categorie.php](./Models/Categorie.php), [BaseCategorieRequest.php](./App/Requests/Base/BaseCategorieRequest.php), [BaseCategorieExport.php](./App/Exports/Base/BaseCategorieExport.php), [BaseCategorieImport.php](./App/Imports/Base/BaseCategorieImport.php), [BaseCategorieSeeder.php](./Database/Seeders/Base/BaseCategorieSeeder.php), [categorie.php](./resources/lang/fr/categorie.php)
- Services, contrôleurs et routes parent : [BaseCategorieService.php](./Services/Base/BaseCategorieService.php), [CategorieService.php](./Services/CategorieService.php), [BaseCategorieController.php](./Controllers/Base/BaseCategorieController.php), [CategorieController.php](./Controllers/CategorieController.php), [CategorieRoute.php](./Routes/CategorieRoute.php)
- Les 5 vues de base `edit_has_many` (`{{-- Gapp v3 --}}`) : [categorie/index.blade.php](./resources/views/categorie/index.blade.php), [categorie/_index.blade.php](./resources/views/categorie/_index.blade.php), [categorie/_table.blade.php](./resources/views/categorie/_table.blade.php), [categorie/_fields.blade.php](./resources/views/categorie/_fields.blade.php), [categorie/_show.blade.php](./resources/views/categorie/_show.blade.php)
- Les 5 vues `custom/` minimales (`@extends`) : [categorie/custom/index.blade.php](./resources/views/categorie/custom/index.blade.php), [categorie/custom/_index.blade.php](./resources/views/categorie/custom/_index.blade.php), [categorie/custom/_table.blade.php](./resources/views/categorie/custom/_table.blade.php), [categorie/custom/_fields.blade.php](./resources/views/categorie/custom/_fields.blade.php), [categorie/custom/_show.blade.php](./resources/views/categorie/custom/_show.blade.php)

---

## 6. Fichiers Inchangés & Tests de Référence

- Couches fonctionnelles compatibles V1/V3 à conserver : `Database/Migrations/`, `Database/data/`, classes enfants `App/Requests/`, `App/Exports/`, `App/Imports/`, `Database/Seeders/` et [CheckDynamicPermission.php](../../app/Http/Middleware/CheckDynamicPermission.php).
- Suite de tests automatisés V3 à utiliser comme référence : [CategorieAndArticleV3Test.php](../../tests/Feature/PkgBlog/CategorieAndArticleV3Test.php).
