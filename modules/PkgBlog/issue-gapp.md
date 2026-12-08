# Issue Gapp : Composant Générique `crud-stats-v3`, Persistance Filtres (`UserModelFilter`) & URL Stats

- **Statut :** open
- **Date et heure :** 2026-12-08 13:45
- **Issue précédente :** [6.issue-gapp-2026-12-05-21h55.md](./issues_closed/6.issue-gapp-2026-12-05-21h55.md)

## 1. Convention de Version & Lock Gapp
- **Marqueurs de verrou :** `// Gapp v3` en PHP et `{{-- Gapp v3 --}}` dans les vues Blade de base.
- **Entité témoin V1 conservée :** `Tag` (`create`, `edit`, `show`, `_edit` et composant V1 `crud-stats-summary`).
- **Entités de référence V3 :** `Article` (pilote actif de cette issue) et `Categorie`.

## 2. Fichiers Supprimés ou Obsolètes
- Aucun fichier supprimé dans `PkgBlog` pour cette évolution ; les vues `Tag` V1 et `crud-stats-summary` V1 restent inchangées.

## 3. Socle Core, Composants Blade & Frontend V3 (Références)
- **Composant Blade générique V3 :** [crud-stats-v3.blade.php](../../resources/views/components/crud-stats-v3.blade.php) factorise les statistiques cliquables, le menu `...` avec toggle, le bouton `<template x-if="hasActiveFilters">` nommé **Supprimer filtre** (évitant le conflit CSS Bootstrap `d-inline-flex` sur `x-show`), le bouton **Fixer / Fixé**, et les indicateurs `loading` / `jobProgress`.
- **Persistance serveur des filtres (`UserModelFilter`) :** [UserModelFilterService.php](../Core/Services/UserModelFilterService.php), [UserModelFilterController.php](../Core/Controllers/UserModelFilterController.php), [UserModelFilterRoute.custom.php](../Core/Routes/UserModelFilterRoute.custom.php) et [admin-v3.blade.php](../../resources/views/layouts/admin-v3.blade.php).
- **Contrôleur générique V3 :** [CrudController.php](../Core/Controllers/Base/CrudController.php) inclut les champs `filterField` issus de `getIndexStats()` dans `extractIndexFilters()` et pré-applique le filtre fixé en base lorsque l'URL ne contient aucun filtre.
- **Frontend `gapp-ui` :** [dataGrid.js](../../resources/js/gapp-ui/alpine/dataGrid.js) et [UrlQuerySync.js](../../resources/js/gapp-ui/core/UrlQuerySync.js) gèrent les paramètres de statistiques dans l'URL (`F5`), l'attachement automatique sur `UserModelFilter` et le détachement complet sur `resetFilters()`.

## 4. Fichiers Générés par Entité (Prototype `Article` V3 avec Lock Gapp)
- **Vue de base modifiée avec verrou `{{-- Gapp v3 --}}` :** [article/_index.blade.php](./resources/views/article/_index.blade.php) remplace le bloc HTML `.stats-summary` dupliqué par le composant générique `x-crud-stats-v3`.
- **Autres fichiers verrouillés `Article` (`// Gapp v3` / `{{-- Gapp v3 --}}`) :** [BaseArticleService.php](./Services/Base/BaseArticleService.php), [BaseArticleController.php](./Controllers/Base/BaseArticleController.php), [ArticleRoute.php](./Routes/ArticleRoute.php) et [article/index.blade.php](./resources/views/article/index.blade.php).
- **Classes enfants et stubs `custom/` (inchangés) :** [ArticleService.php](./Services/ArticleService.php), [ArticleController.php](./Controllers/ArticleController.php) et `resources/views/article/custom/*.blade.php`.
- **Action attendue sur le générateur Gapp3 (`_index.ejs`) :** remplacer le bloc `.stats-summary` généré dans le template V3 par l'appel unique au composant `x-crud-stats-v3`.

## 5. Cas `edit_has_many` & Tests de Référence
- **Parent / Enfant `edit_has_many` :** [CategorieService.php](./Services/CategorieService.php), [CategorieController.php](./Controllers/CategorieController.php) et [ArticleService.php](./Services/ArticleService.php).
- **Tests PHPUnit de référence :** [ArticleV3Test.php](../../tests/Feature/PkgBlog/Article/ArticleV3Test.php) (`test_article_uses_crud_stats_v3_component_and_persists_pinned_filters` et `test_article_v3_url_filters_and_sort_persist_after_reload`).
