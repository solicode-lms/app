# Issue Gapp : Vue Widgets Générique CRUD V3 (`_widgets.blade.php` & `crud-widgets-v3`)

- **Statut :** open
- **Date et heure :** 2026-12-08 14:15
- **Issue précédente :** [7.issue-gapp-2026-12-08-13h56.md](./issues_closed/7.issue-gapp-2026-12-08-13h56.md)

## 1. Convention de Version & Lock Gapp
- **Marqueurs de verrou :** `// Gapp v3` en PHP et `{{-- Gapp v3 --}}` dans les vues Blade de base.
- **Entité témoin V1 conservée :** `Tag` (`create`, `edit`, `show`, `_edit` et composant V1 `crud-stats-summary`).
- **Entités de référence V3 :** `Article` (pilote actif de cette issue) et `Categorie`.

## 2. Fichiers Supprimés ou Obsolètes
- Aucun fichier supprimé dans `PkgBlog` pour cette évolution.

## 3. Socle Core, Composants Blade & Frontend V3 (Références)
- **Métadonnées génériques côté service :** [Base3Service.php](../Core/Services/Base3Service.php) expose `getWidgetViewConfig()` (détection automatique de `title_field`, `subtitle_field`, `color_field`, `icon_field`, `badges` relationnels/booléens et `meta_fields`) et inclut `toString` dans `serializeItem()` comme contenu par défaut.
- **Contrôleur générique V3 :** [CrudController.php](../Core/Controllers/Base/CrudController.php) transmet `widgetViewConfig` dans `index()` (HTML et JSON) dès qu'une vue `'widgets'` est déclarée dans `getViewTypes()`.
- **Contexte global UI :** [admin-v3.blade.php](../../resources/views/layouts/admin-v3.blade.php) injecte `widgetViewConfig` dans `#gapp-ui-context`.
- **Composant Blade générique V3 :** [crud-widgets-v3.blade.php](../../resources/views/components/crud-widgets-v3.blade.php) rend automatiquement toute entité V3 sous forme de cartes AdminLTE V3 (avec fallback sur `toString` pour ne jamais laisser le corps vide, ou `widget_html` si fourni), sélection groupée, drag-and-drop et actions `show`/`edit`/`destroy`.
- **Frontend `gapp-ui` :** [UrlQuerySync.js](../../resources/js/gapp-ui/core/UrlQuerySync.js) et [dataGrid.js](../../resources/js/gapp-ui/alpine/dataGrid.js) gèrent la persistance de `view_type` dans l'URL et l'extraction dynamique des cartes via `widgetCardMeta()`.

## 4. Fichiers Générés par Entité (`Article` Pilote avec Lock Gapp)
- **Nouvelle vue générée standard (`{{-- Gapp v3 --}}`) :** [article/_widgets.blade.php](./resources/views/article/_widgets.blade.php) déclare `@section('article-widgets')` autour du composant générique `x-crud-widgets-v3`.
- **Nouveau stub surchargeable :** [article/custom/_widgets.blade.php](./resources/views/article/custom/_widgets.blade.php) (`@extends('PkgBlog::article._widgets')`) permet au développeur de personnaliser l'affichage widget sans modifier le fichier Gapp.
- **Vue de base modifiée (`{{-- Gapp v3 --}}`) :** [article/_index.blade.php](./resources/views/article/_index.blade.php) inclut `PkgBlog::article._widgets` sous `x-show="viewType === 'widgets'"`.
- **Action attendue sur Gapp3 :** générer systématiquement les `6` vues de base (`index`, `_index`, `_table`, `_widgets`, `_fields`, `_show`) et leurs `6` stubs `custom/` pour chaque entité V3, avec inclusion de `_widgets` dans `_index.ejs`.
- **Classe enfant démonstratrice :** [ArticleService.php](./Services/ArticleService.php) active `table` + `widgets` dans `getViewTypes()`.

## 5. Cas `edit_has_many` & Tests de Référence
- **Parent / Enfant `edit_has_many` :** [CategorieService.php](./Services/CategorieService.php), [CategorieController.php](./Controllers/CategorieController.php) et [ArticleService.php](./Services/ArticleService.php).
- **Tests PHPUnit de référence :** [ArticleV3Test.php](../../tests/Feature/PkgBlog/Article/ArticleV3Test.php) (`test_article_v3_renders_generic_widgets_view_and_persists_view_type_in_url`).
