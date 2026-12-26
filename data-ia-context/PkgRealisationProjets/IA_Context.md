# `PkgRealisationProjets` — Contexte IA

## 1. Mission & Périmètre
Gère le déploiement opérationnel des projets auprès des groupes (`AffectationProjet`), le suivi global de réalisation par apprenant (`RealisationProjet`), le dépôt de livrables (`LivrablesRealisation`) et le recalibrage de notes.

## 2. Entités & Liens Inter-Packages
- **`AffectationProjet`** (`affectation_projets`, **V3**) : Attribution d'un projet à un `Groupe` pour une année (`groupe_id` `NOT NULL`, `sous_groupe_id` supprimé par `T-013` ; ➔ `PkgCreationProjet::Projet`, `PkgApprenants::Groupe`, `PkgFormation::AnneeFormation`, onglet `EditHasMany` `RealisationProjet` V3 actif).
- **`RealisationProjet`** (`realisation_projets`, **V3**) : Avancement, progression et notes cachées d'un apprenant (Scope Global `apprenant_actif`, `Base3Service`, `CrudController`, `V1CompatibilityTrait` pour `Apprenant::_show` V1, onglet `EditHasMany` `LivrablesRealisation` V3 actif ; `RealisationTache` V1 hors périmètre accessible par lien filtré).
- **`LivrablesRealisation`** (`livrables_realisations`, **V3**) : Livrables soumis par l'apprenant (`Base3Service`, `CrudController`, `V1CompatibilityTrait`, lien + raccourci `github.dev`, scoping `apprenant`/`formateur`).
- **`EtatsRealisationProjet`** (**`business_only` V3**, sans CRUD HTTP/UI) : États globaux d'avancement des réalisations de projet (`EtatsRealisationProjetService::getByCode`, `getByFormateur`). Package **`100 % V3`** (fichiers orphelins `Validation` et `WorkflowProjet` supprimés).

## 3. Cadre Suivi & Mécanismes Réutilisables
- **Cadres :** [gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-v3](../cadres/gapp-v3/cadre-gapp-v3.md) (`AffectationProjet`, `RealisationProjet` et `LivrablesRealisation` en `Base3Service` / `CrudController` avec `V1CompatibilityTrait` ; Observers `AffectationProjetObserver` et `RealisationProjetObserver` ➔ `JobManager`).
- **Services réutilisables :**
  - `AffectationProjetService` : initialisation par lot des `RealisationProjet` et `RealisationTache` (`createdObserverJob` / `deletedObserverJob`), filtrage dynamique `groupesByProjet`, export Excel/CSV `exportPV`, et `AffectationProjetWidgetTrait::getProjetsActifsPourFormateur()`.
  - `RealisationProjetService` : recalcul des caches de progression (`note_cache`, `bareme_cache`), `calculerNoteAvecEchelle()`, scoping `applyOwnershipScope()` (`formateur` vs `apprenant` même groupe), `serializeItem()` enrichi (carte projet, barre 2 segments, note recalibrée, livrables attendus/soumis + `.dev`, `can_manage_livrables`, lien direct `realisation_taches_url`), modale rapide Gapp V3 `realisationProjet.quickLivrables` dans `realisationProjet/custom/_index.blade.php` + `_table.blade.php`, et traits widgets `RealisationProjetWidgetAmorcageTrait` (`IND-100`), `RealisationProjetWidgetGatingTrait` (`IND-101`), `RealisationProjetWidgetTrvsTrait` (`IND-106`).
  - `LivrablesRealisationService` : `beforeCreateRules()` / `beforeUpdateRules()` sécurisant le mode Apprenant via `ActiveRoleService` (propriétaire `realisation_projet_id`, appartenance `livrable.projet_id`, blocage `is_affichable_seulement_par_formateur`, anti-doublon `(realisation_projet_id, livrable_id)` et auto-remplissage de `titre`).

## 4. Sous-Fichiers du Package
- **Structure BDD :** [database.md](./database.md)
- **Cas d'utilisation :** [use-cases.md](./use-cases.md)
- **UI & Paramétrage :** [ui-et-parametrage.md](./ui-et-parametrage.md)
