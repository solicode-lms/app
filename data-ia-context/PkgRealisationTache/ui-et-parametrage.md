# `PkgRealisationTache` — UI, Filtres & Points de Vigilance

## 1. Vues `custom/` (100 % V3 `Base3Service` + `CrudController` + `gapp-ui`)
- **`RealisationTache` (`full_crud` V3, 3 vues) :**
  - `realisationTache/custom/_index.blade.php` : barre réactive des macro-situations (`SITUATION_WORKFLOW_MAP`), panneau `#custom-etats-panel` (`SITUATION_CUSTOM`), sélecteur de vue (`table`, `kanban`, `table-evaluation` par défaut pour `evaluateur` non-`formateur`), zéro `ViewStateService`, zéro `<x-guide-aide-button />` doublon.
  - `realisationTache/custom/_table.blade.php` : cartes `.tache-card`, `.realisation-etat` (inline `etat_realisation_tache_id`), `.livrables-list` (avec raccourci `.dev`) et lien `Livrables`.
  - `realisationTache/custom/_kanban.blade.php` : colonnes `WorkflowTache` avec `sysColor`, option « Masquer les colonnes vides », cartes glisser-déposer HTML5 + sélecteur rapide reliés à `patchInline` (`422` sans déplacement en cas d'échec métier).
  - `realisationTache/custom/_table_evaluation.blade.php` : édition inline `note` et `remarque_evaluateur`, liens rapides `Livrables` et `Projet`.
  - `realisationTache/custom/_fields.blade.php` : barème dynamique `note` (`step=0.25`, `max=tache.note`), visibilité conditionnelle `is_live_coding`, aide non-modale sur `remarques_formateur`.
- **`TacheAffectation` (`full_crud` V3) :** `tacheAffectation/custom/_table.blade.php` (`seuil_live_coding` inline) et `tacheAffectation/custom/_fields.blade.php` (bornes `1..100 %`, défaut `50`).
- **Sous-CRUDs V3 :** `EtatRealisationTache` (`full_crud`), `HistoriqueRealisationTache` (`embedded_crud`), `LiveCoding` (`full_crud`), `RevisionTache` (`full_crud`), `WorkflowTache` (`full_crud`). `CommentaireRealisationTache` est en `business_only`.

## 2. Règles & Pièges Anti-Régression
- **Scoping & filtres stateless :** `RealisationTacheService` mémorise les filtres actifs (`activeFilters`) pendant `paginateStateless()` et `RealisationTacheController::extractIndexFilters()` normalise à la fois les paramètres V3 (`filters[...]`, plats) et les URLs historiques V1 des widgets (`filter.realisationTache.*`, `contextKey=realisationTache.index`) pour pré-filtrer `tache_id` dans `RealisationTacheFilterTrait`.
- **Rechargement relation après `patchInline` / `update` :** `RealisationTacheCrudTrait::afterUpdateRules()` recharge `etatRealisationTache.workflowTache` et `sysColor` et `RealisationTacheService::applyInlinePatch()` rafraîchit l'item pour retourner le bon `workflow_code` au Kanban.
- **SSOT Mapping :** Consommer `RealisationTacheService::SITUATION_WORKFLOW_MAP` via `@json(...)` (jamais de dictionnaire en dur dans Blade/JS).
