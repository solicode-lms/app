# Base de Données : `PkgCreationTache`

## 1. `taches` (`Tache extends BaseTache`)
- **Colonnes clés :** `titre`, `description`, `date_debut`, `date_fin`, `projet_id`, `priorite_tache_id`, `phase_projet_id`, `is_live_coding_task`, `seuil_live_coding`, `ordre`, `reference`.
- **Relations :** `projet` (`PkgCreationProjet`), `prioriteTache`, `phaseProjet`, `livrables` (pivot `livrable_tache`), `realisationTaches` (`PkgRealisationTache`).
- **Méthodes modèle :** `generateReference()` (`{projet->reference}-{titre}`), `isPrototype()` (phase `N2`), `getSeuilLiveCoding()` (défaut `50 %`).

## 2. `phase_projets` & `priorite_taches`
- Tables de référence des phases de projet et niveaux de priorité.
