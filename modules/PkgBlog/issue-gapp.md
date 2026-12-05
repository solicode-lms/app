# Issue Gapp : Boutons Statistiques & URL Filtres/Tri V3

- **Statut :** open
- **Date et heure :** 2026-12-05 17:30
- **Issue précédente :** [1.issue-gapp-2026-12-05-14h26.md](./issues_closed/1.issue-gapp-2026-12-05-14h26.md)

## 1. Clé `filterField` des boutons statistiques (`Base/` avec `// TODO - Gapp`)

- **Bogue :** [BaseFormateurService.php](../PkgFormation/Services/Base/BaseFormateurService.php) (`// TODO - Gapp`) émettait `'specialites'` au lieu de `'specialite_id'` (`foreign_key` de [BaseFormateur.php](../PkgFormation/Models/Base/BaseFormateur.php)).
- **Attendu Gapp :** utiliser `foreign_key` dans `getIndexStats()` pour toute relation `ManyToMany`/`ManyToOne` afin de filtrer via [CrudController.php](../Core/Controllers/Base/CrudController.php).
- **Validation :** [FormateurStatFilterTest.php](../../tests/Feature/PkgFormation/Formateur/FormateurStatFilterTest.php).

## 2. Prototype `Article` : Filtres et tri persistés dans l'URL

- **Comportement :** sur [article/_index.blade.php](./resources/views/article/_index.blade.php) (`{{-- Gapp v3 --}}`, mode `!$isMany`), `'syncFiltersInUrl' => true` et `$resolvedInitialFilters` synchronisent filtres et tri (`sort`, `dir`) dans l'URL.
- **Socle JS :** [UrlQuerySync.js](../../resources/js/gapp-ui/core/UrlQuerySync.js) et [dataGrid.js](../../resources/js/gapp-ui/alpine/dataGrid.js) lisent et écrivent les filtres actifs, puis pré-sélectionnent Select2 au chargement.
- **Validation :** [ArticleV3Test.php](../../tests/Feature/PkgBlog/Article/ArticleV3Test.php) et [CategorieV3Test.php](../../tests/Feature/PkgBlog/Categorie/CategorieV3Test.php).
