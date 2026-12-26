# `PkgBlog` — Contexte IA

## 1. Mission & Périmètre
Package **prototype officiel du générateur Gapp V3** servant de référence vivante pour les évolutions `ActiveUI` (Tailwind CSS + Alpine.js sans jQuery), `gapp-ui`, `Base3Service`, `CrudController` et l'édition inline/bulk (`issue-gapp.md`).

## 2. Entités & Liens Inter-Packages
- **Modèles (`modules/PkgBlog/Models/`) :** `Article`, `Categorie` (`edit_has_many` vers `Articles`), `Tag`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md) (`// Gapp v3`, `{{-- Gapp v3 --}}`, `Base3Service`, `CrudController`).
- **Prototype `ActiveUI` (Jalon 3 validé, `issue-gapp.md` #12) :** Les 3 entités (`Article`, `Categorie`, `Tag`) étendent `layouts.admin-tw` (`100 % ActiveUI`, zéro Bootstrap, zéro jQuery) avec `<x-ui.crud-header>`, `<x-ui.crud-stats />`, `<x-ui.crud-widgets />`, `<x-ui.modal :flush="true">` (pied fixe + `Ctrl + S`), `.aui-segmented` (2 vues `Tableau` + `Widgets` par défaut dans `Base3Service`), `.aui-bulk-bar` sticky, `AuiSelectBridge`, `RichTextAdapter` natif et `DateTimeAdapter` Flatpickr.
- **Spécifique `Article` :** Boutons inline booléens `[Oui]` `[Non]`, colonne groupée `viewTableGroups` (`custom/columns/article.blade.php`), filtres et statistiques surchargés dans `ArticleService.php`.

## 4. À Compléter via `ia-context-dev`
- Exécuter `/ia-context-dev` sur `PkgBlog` pour détailler `database.md` et `use-cases.md`.
