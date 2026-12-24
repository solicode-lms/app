# `PkgRealisationTache` — UI, Filtres & Points de Vigilance

## 1. Vues `custom/` (V1 `TableUI / FilterUI`)
- `realisationTache/custom/_index.blade.php` : barre de pills de macro-situations, panneau `#custom-etats-panel` (`SITUATION_CUSTOM`), compteur d'inactifs.
- `realisationTache/custom/fields/tache.blade.php` : badge durée d'inactivité (`X h Y min`, séance, dernier événement).

## 2. Règles & Pièges Anti-Régression
- **Scoping parent obligatoire :** Tout audit ou détection d'inactivité doit s'intersecter avec les filtres `ViewState` actifs (`Affectation_projet_id`, `Groupe_id`, `Filiere_id`, etc.).
- **Nomenclature `FilterUI` :** `filter.realisationTache.[relation].[champ]`.
- **Purge URL JS :** Utiliser `window.history.replaceState` lors du changement de situation pour purger les paramètres résiduels non préfixés.
- **SSOT Mapping :** Consommer `RealisationTacheService::SITUATION_WORKFLOW_MAP` via `@json(...)` (jamais de dictionnaire en dur dans Blade/JS).
