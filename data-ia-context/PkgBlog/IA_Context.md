# `PkgBlog` — Contexte IA

## 1. Mission & Périmètre
Package **prototype officiel du générateur Gapp V3** servant de référence vivante pour les évolutions `ActiveUI` (Tailwind CSS + Alpine.js sans jQuery), `gapp-ui`, `Base3Service`, `CrudController` et l'édition inline/bulk (`issue-gapp.md`).

## 2. Entités & Liens Inter-Packages
- **Modèles (`modules/PkgBlog/Models/`) :** `Article` (SQL), `Categorie` (SQL, `display: relation_manager_tab` vers `Articles`), `Tag` (`storage_driver: yaml` sur `YamlBase3Service` + `modules/PkgBlog/Database/data/tags.yaml`).

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md) (`// Gapp v3`, `{{-- Gapp v3 --}}`, `Base3Service`, `YamlBase3Service`, `CrudController`).
- **Prototype `ActiveUI` & Personnalisation `Zero-Stub` :** Les 3 entités (`Article`, `Categorie`, `Tag`) étendent `layouts.admin-tw` (`100 % ActiveUI`, zéro stub `custom/` vide) avec `<x-ui.crud-header>`, `<x-ui.crud-stats />`, `<x-ui.crud-widgets />`, `<x-ui.modal :flush="true">`, registre de saisie `<x-ui.field.*>`, `.aui-segmented`, `.aui-bulk-bar`, `AuiSelectBridge`, `RichTextAdapter` et `DateTimeAdapter`.
- **Vitrine complète sur `Article` (`gapp/entities/PkgBlog/Article.yaml` & `ArticleService.php`) :**
  - **Phase 1 (UI chirurgicale `100 % Garde parent`) :** colonne groupée `custom/columns/article.blade.php`, bloc libre `custom_blocks` (`custom/blocks/editorial_preview.blade.php`, aperçu temps réel Alpine) et slot silencieux `custom/slots/show_bottom.blade.php`.
  - **Phase 2 (YAML Mixin & Field Registry) :** mixin réutilisable `gapp/mixins/editorial_content.yaml`, directives `placeholder`, `help` et `on_change: server:suggest_publication_date` sur `<x-ui.field.*>`.
  - **Phase 3 (Hooks, Handlers & Événements) :** `ArticleService` implémente `beforeCreate()` (trim + slug `reference`), `beforeUpdate()`, `$namedHandlers['suggest_publication_date']` et `$emitLifecycleEvents = true` (`EntityLifecycleEvent`).

## 4. À Compléter via `ia-context-dev`
- Exécuter `/ia-context-dev` sur `PkgBlog` pour détailler `database.md` et `use-cases.md`.
