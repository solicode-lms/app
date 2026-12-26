# Issue Gapp #12 — Migration des Vues CRUD V3 vers `ActiveUI` (Tailwind CSS + Alpine.js sans jQuery)

## 0. Métadonnées
- **Statut :** open
- **Date et heure :** 2026-12-26 11:12
- **Issue précédente archivée :** [11.issue-gapp-2026-12-24-14h35.md](./issues_closed/11.issue-gapp-2026-12-24-14h35.md)
- **Validation Concepteur :** Validé visuellement sur les 3 thèmes (`Indigo`, `Teal`, `Sombre`) le 2026-12-26.

## 1. Convention de Version & Lock Gapp
- **Verrous conservés :** `// Gapp v3` (PHP) et `{{-- Gapp v3 --}}` (Blade).
- **Entités de référence V3 `ActiveUI` :** `Article`, `Categorie` (`edit_has_many` vers `Articles`) et `Tag` (les 3 entités de `PkgBlog` sont désormais 100 % alignées sur `layouts.admin-tw` et `ActiveUI`, zéro Bootstrap 4, zéro jQuery).
- **Double vue par défaut (`Base3Service`) :** Tout CRUD V3 expose désormais par défaut `Vue Tableau` (`table`) et `Vue Widgets` (`widgets`) via `Base3Service::getViewTypes()`.

## 2. Fichiers Supprimés ou Obsolètes
- Aucun fichier supprimé dans cette itération.
- **Surcharge retirée (devenue par défaut dans `Base3Service`) :** `ArticleService::getViewTypes()` supprimée dans [ArticleService.php](./Services/ArticleService.php).
- **Classes et composants legacy remplacés dans les vues générées :**
  - `layouts.admin-v3` remplacé par `layouts.admin-tw`.
  - `<x-crud-header>`, `<x-crud-stats-v3 />`, `<x-crud-widgets-v3 />` remplacés par `<x-ui.crud-header>`, `<x-ui.crud-stats />`, `<x-ui.crud-widgets />`.
  - Conteneurs `.iziModal` remplacés par `<x-ui.modal :flush="true" ...>` avec corps scrollable `data-aui-modal-body` et pied fixe `.aui-modal-footer` (boutons liés via `form="..."` + raccourci `Ctrl + S`).
  - Menu déroulant de changement de vue remplacé par des boutons segmentés `.aui-segmented` / `.aui-segmented-btn`.
  - Barre d'actions groupées rendue collante au scroll via `.aui-bulk-bar` + bouton **Désélectionner**.
  - Toutes les classes Bootstrap 4 (`card`, `row`, `col-*`, `btn-*`, `badge-*`, `form-control`, `input-group`, `d-flex`, `d-none`, `nav-tabs`, `custom-switch`, `dropdown-menu`, `modal-footer`, `invalid-feedback`) remplacées par des primitives `.aui-*` et des utilitaires Tailwind CSS (`TRUE_BOOTSTRAP_HITS=0`).

## 3. Socle Core, ActiveUI & Frontend `gapp-ui` (Références)
- **Service socle PHP :**
  - [Base3Service.php](../Core/Services/Base3Service.php) (`getViewTypes()` retourne `table` + `widgets` par défaut).
- **Socle Design System `ActiveUI` :**
  - [tokens.css](../../resources/css/design-system/tokens.css) (3 thèmes `indigo`, `teal`, `dark`, palette douce `T-053`).
  - [components.css](../../resources/css/design-system/components.css) (primitives CRUD `.aui-switch`, `.aui-select-*`, `.aui-richtext*`, `.aui-modal-loading-pill`, `.aui-loading-overlay`, `.aui-sortable`, `.aui-editable-cell`, `.aui-segmented*`, `.aui-bulk-bar`, `.aui-modal-footer`, `.aui-drag-handle`, `.gapp-drag-over::after`, thème Flatpickr `--aui-*`).
  - [admin-tw.css](../../resources/css/admin-tw.css) et [admin-tw.js](../../resources/js/admin-tw.js) (`modalMeta`, `gapp:modal-closed`, `auiModal`).
  - [modal.blade.php](../../resources/views/components/ui/modal.blade.php) (props `id`, `flush`, titre/sous-titre dynamiques, pilule AJAX non bloquante).
  - [crud-header.blade.php](../../resources/views/components/ui/crud-header.blade.php).
  - [crud-stats.blade.php](../../resources/views/components/ui/crud-stats.blade.php).
  - [crud-widgets.blade.php](../../resources/views/components/ui/crud-widgets.blade.php).
- **Adaptateurs `gapp-ui` sans jQuery (compatibilité `admin-v3` préservée) :**
  - [IziModalAdapter.js](../../resources/js/gapp-ui/core/IziModalAdapter.js).
  - [AuiSelectBridge.js](../../resources/js/gapp-ui/core/AuiSelectBridge.js) et [Select2Adapter.js](../../resources/js/gapp-ui/core/Select2Adapter.js).
  - [RichTextAdapter.js](../../resources/js/gapp-ui/core/RichTextAdapter.js).
  - [DateTimeAdapter.js](../../resources/js/gapp-ui/core/DateTimeAdapter.js).
  - [Notifier.js](../../resources/js/gapp-ui/core/Notifier.js).
  - [dataGrid.js](../../resources/js/gapp-ui/alpine/dataGrid.js) (`gridRootEl()`, loader `.aui-loading-overlay`, `sortClass`, `widgetCardMeta`, réordonnancement optimiste Drag & Drop).
  - [entityFormModal.js](../../resources/js/gapp-ui/alpine/entityFormModal.js) (`[data-gapp-modal]`, `_rootEl`, raccourci `Ctrl + S` sur la modale au sommet de la pile).
  - [entityDetailModal.js](../../resources/js/gapp-ui/alpine/entityDetailModal.js) (`[data-gapp-modal]`).

## 4. Fichiers Générés par Entité (Avec Lock `{{-- Gapp v3 --}}`)
- **`Article` (référence complète : filtres, inline texte/booléen/select, switch, Flatpickr, éditeur riche, M2O, M2M, colonne groupée) :**
  - [article/index.blade.php](./resources/views/article/index.blade.php)
  - [article/_index.blade.php](./resources/views/article/_index.blade.php)
  - [article/_table.blade.php](./resources/views/article/_table.blade.php)
  - [article/_fields.blade.php](./resources/views/article/_fields.blade.php)
  - [article/_show.blade.php](./resources/views/article/_show.blade.php)
  - [article/_widgets.blade.php](./resources/views/article/_widgets.blade.php)
  - [article/custom/columns/article.blade.php](./resources/views/article/custom/columns/article.blade.php)
- **`Tag` (référence M2M simple + inline texte) :**
  - [tag/index.blade.php](./resources/views/tag/index.blade.php)
  - [tag/_index.blade.php](./resources/views/tag/_index.blade.php)
  - [tag/_table.blade.php](./resources/views/tag/_table.blade.php)
  - [tag/_fields.blade.php](./resources/views/tag/_fields.blade.php)
  - [tag/_show.blade.php](./resources/views/tag/_show.blade.php)
  - [tag/_widgets.blade.php](./resources/views/tag/_widgets.blade.php)

## 5. Cas `edit_has_many` & Tests de Référence
- **Parent `Categorie` (onglets fixes + sous-CRUD `Article` + modales empilées sœurs téléportées dans `body` + aperçu `_show`) :**
  - [categorie/index.blade.php](./resources/views/categorie/index.blade.php)
  - [categorie/_index.blade.php](./resources/views/categorie/_index.blade.php)
  - [categorie/_table.blade.php](./resources/views/categorie/_table.blade.php)
  - [categorie/_fields.blade.php](./resources/views/categorie/_fields.blade.php)
  - [categorie/_show.blade.php](./resources/views/categorie/_show.blade.php)
  - [categorie/_widgets.blade.php](./resources/views/categorie/_widgets.blade.php)
- **Tests PHPUnit de référence (`14/14` PASS, `236` assertions) :**
  - [ArticleV3Test.php](../../tests/Feature/PkgBlog/Article/ArticleV3Test.php)
  - [CategorieV3Test.php](../../tests/Feature/PkgBlog/Categorie/CategorieV3Test.php)
  - [TagCrudTest.php](../../tests/Feature/PkgBlog/Tag/TagCrudTest.php)
- **Critère de recette Gapp3 :** Après adaptation des templates EJS dans `generator/templates/resources/`, régénérer `Article`, `Categorie` et `Tag` via `gapp make:crud`, vérifier zéro écart fonctionnel/visuel (`TRUE_BOOTSTRAP_HITS=0`) et `14/14` tests `PkgBlog` verts.
