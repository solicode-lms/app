# Issue Gapp : Section Blade Surchargeable pour les Actions Secondaires (`actions-secondary-group`)

- **Statut :** open
- **Date et heure :** 2026-12-24 10:38
- **Issue précédente :** [8.issue-gapp-2026-12-08-14h31.md](./issues_closed/8.issue-gapp-2026-12-08-14h31.md)

## 1. Convention de Version & Lock Gapp
- **Marqueurs de verrou :** `// Gapp v3` en PHP et `{{-- Gapp v3 --}}` dans les vues Blade de base.
- **Entités de référence V3 :** `Article` (pilote actif de cette issue), `Categorie` et `Tag` (les trois entités de `PkgBlog` utilisent désormais les vues `_table.blade.php` V3 avec verrou `{{-- Gapp v3 --}}`).

## 2. Fichiers Supprimés ou Obsolètes
- Aucun fichier supprimé dans `PkgBlog` pour cette évolution.

## 3. Socle Core & Frontend V3 (Références)
- Aucune modification dans `modules/Core/` ni `resources/js/gapp-ui/` pour cette évolution purement Blade.

## 4. Fichiers Générés par Entité (Avec Lock Gapp)
- **Vue de base modifiée avec verrou `{{-- Gapp v3 --}}` :** [article/_table.blade.php](./resources/views/article/_table.blade.php) enveloppe le contenu de `<div class="actions-secondary-group">` avec `@section('article-actions-secondary')` et `@show`.
- **Stub surchargeable côté développeur :** [article/custom/_table.blade.php](./resources/views/article/custom/_table.blade.php) (`@extends('PkgBlog::article._table')`) peut ainsi ajouter des boutons d'action secondaires par ligne via la section `article-actions-secondary` sans modifier le fichier verrouillé.
- **Autres vues `_table.blade.php` V3 concernées lors de la régénération :** [categorie/_table.blade.php](./resources/views/categorie/_table.blade.php) et [tag/_table.blade.php](./resources/views/tag/_table.blade.php) portent aussi `<div class="actions-secondary-group">` et recevront `@section('categorie-actions-secondary')` / `@section('tag-actions-secondary')` lors de la régénération.
- **Action attendue sur Gapp3 (`table.ejs`) :** dans le template `resources/table.ejs` de `gapp3`, envelopper le contenu de `<div class="actions-secondary-group">` (y compris la boucle `entityActions` lorsqu'elle existe) avec `@section('<%- iModel.name %>-actions-secondary')` et `@show`, puis régénérer `PkgBlog` sans écart avant de régénérer les autres entités V3 (ticket `T-025`).

## 5. Cas `edit_has_many` & Tests de Référence
- **Parent / Enfant `edit_has_many` :** [CategorieService.php](./Services/CategorieService.php), [CategorieController.php](./Controllers/CategorieController.php) et [ArticleService.php](./Services/ArticleService.php).
- **Tests PHPUnit de référence :** [ArticleV3Test.php](../../tests/Feature/PkgBlog/Article/ArticleV3Test.php).
