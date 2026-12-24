# `PkgBlog` — Contexte IA

## 1. Mission & Périmètre
Package **prototype officiel du générateur Gapp V3** servant de référence vivante pour les évolutions `gapp-ui`, `Base3Service`, `CrudController` et l'édition inline/bulk (`issue-gapp.md`).

## 2. Entités & Liens Inter-Packages
- **Modèles (`modules/PkgBlog/Models/`) :** `Article`, `Categorie`, `Tag`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md) (`// Gapp v3`, `{{-- Gapp v3 --}}`, `Base3Service`, `CrudController`).
- **Spécifique au prototype :** Toute évolution dans `PkgBlog` est pilotée via le skill `gapp-prototype` et consignée dans `modules/PkgBlog/issue-gapp.md`. En `v0.5.0` (`T-029` & `T-030`, `modules/PkgBlog/.gapp.json`), `Article` porte les boutons inline booléens `[Oui]` `[Non]`, le spinner non bloquant et la colonne groupée `viewTableGroups` (`article` rendue via `custom/columns/article.blade.php`).

## 4. À Compléter via `ia-context-dev`
- Exécuter `/ia-context-dev` sur `PkgBlog` pour détailler `database.md` et `use-cases.md`.
