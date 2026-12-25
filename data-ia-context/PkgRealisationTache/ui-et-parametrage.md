# `PkgRealisationTache` — UI, Filtres & Points de Vigilance

## 1. Vues `custom/` (V1 `TableUI / FilterUI` + sous-CRUDs V3)
- `realisationTache/custom/_index.blade.php` (V1) : barre de pills de macro-situations, panneau `#custom-etats-panel` (`SITUATION_CUSTOM`), compteur d'inactifs.
- `realisationTache/custom/fields/tache.blade.php` (V1) : badge durée d'inactivité (`X h Y min`, séance, dernier événement).
- **Entités migrées en V3 (`Base3Service` + `CrudController` + `gapp-ui`) :** `EtatRealisationTache` (`full_crud`), `HistoriqueRealisationTache` (`embedded_crud`, surcharge `custom/_table.blade.php` avec `changement_lines` sans XSS et `dateModification_humain`), `LiveCoding` (`full_crud`, sans `<x-guide-aide-button />`), `RevisionTache` (`full_crud`), `WorkflowTache` (`full_crud`, bouton/route `workflowTaches.resyncEtatsFormateurs`). `CommentaireRealisationTache` est en `business_only`.

## 2. Règles & Pièges Anti-Régression
- **Scoping parent obligatoire :** Tout audit ou détection d'inactivité doit s'intersecter avec les filtres `ViewState` actifs (`Affectation_projet_id`, `Groupe_id`, `Filiere_id`, etc.).
- **Nomenclature `FilterUI` :** `filter.realisationTache.[relation].[champ]`.
- **Convention stricte des liens depuis les widgets vers `realisationTaches.index` (`SetViewStateMiddleware`) :** Toute URL doit préserver la casse PascalCase devant chaque saut de relation et inclure `contextKey=realisationTache.index`, `filter.realisationTache.RealisationProjet.Affectation_projet_id` (filtre Projet/Affectation, qui pré-filtre aussi `<select name="tache_id">` côté serveur dans `RealisationTacheFilterTrait`) et `filter.realisationTache.tache_id` *(et `filter.realisationTache.RealisationProjet.AffectationProjet.Groupe_id` si repli groupe sans affectation unique)*. Ne jamais utiliser `realisationProjet.affectationProjet.*` en minuscules.
- **Purge URL JS :** Utiliser `window.history.replaceState` lors du changement de situation pour purger les paramètres résiduels non préfixés.
- **SSOT Mapping :** Consommer `RealisationTacheService::SITUATION_WORKFLOW_MAP` via `@json(...)` (jamais de dictionnaire en dur dans Blade/JS).
