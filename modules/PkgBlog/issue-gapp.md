# Issue Gapp — Colonne Groupée Native (`viewTableGroups`) & Partiel `custom/columns/`

- **Statut :** open
- **Date et heure :** 2026-12-24 14:25
- **Issue précédente archivée :** [issues_closed/10.issue-gapp-2026-12-24-13h25.md](./issues_closed/10.issue-gapp-2026-12-24-13h25.md)

## 1. Convention de Version & Lock Gapp
- **Verrous cibles :** `// Gapp v3` (PHP) et `{{-- Gapp v3 --}}` (Blade).
- **Entités de référence V3 :** `Article`, `Categorie`, `Tag` dans `modules/PkgBlog/`.

## 2. Fichiers Supprimés ou Obsolètes
- Aucun fichier supprimé. Le mécanisme V3 remplace le besoin de recopier `_table.blade.php` dans `custom/_table.blade.php` *(et reste distinct des anciens partiels V1 `custom/fields/`)*.

## 3. Socle Core & Prototypes Référencés
- `modules/PkgBlog/resources/views/article/_table.blade.php` *(marqueurs `{{-- TODO - Gapp : ... --}}` pour colonne groupée `Article` avec tri `titre`, inline optionnel `titre` et délégation `@if(view()->exists(...))` ➔ `@include(...)` avec repli natif)*
- `modules/PkgBlog/resources/views/article/custom/columns/article.blade.php` *(nouveau partiel dédié V3 avec directives Alpine `item.*`)*

## 4. Nouvelles Métadonnées Natives Attendues (`PkgGapp` & `gapp3`)
- `db_schemas/tables/e_metadata_definitions.json` : `viewTableGroups` (`model`, `Json`), `viewTableCustomView` (`field`, `String`), `viewTableFieldGroup` (`field`, `String`), `viewTableFieldOrder` (`field`, `Integer`).
- Côté `gapp3` : `metadata/components/` (`ViewTable`, `ViewTableField`), `generator/templateModels/views/TableViewDataTemplate.js`, `generator/templates/resources/table.ejs`, `generator/templates/resources/custom/column.custom.ejs`, `generator/enum/FileNature.js`, `generator/generators/CrudGenerator.js`.

## 5. Tests de Référence
- `tests/Feature/PkgBlog/Article/ArticleV3Test.php`
