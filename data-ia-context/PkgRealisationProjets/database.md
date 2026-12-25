# Base de Données : `PkgRealisationProjets`

## 1. `affectation_projets` (`AffectationProjet extends BaseAffectationProjet`)
- **Colonnes clés :** `projet_id`, `groupe_id` (`NOT NULL`, `sous_groupe_id` supprimé par `T-013`), `annee_formation_id`, `date_debut`, `date_fin`, `seuil_blocage_minutes`, `seuil_live_coding`, `echelle_note_cible`, `reference`.
- **Format `reference` :** `{projet->reference}.{groupe->reference}`.

## 2. `realisation_projets` (`RealisationProjet extends BaseRealisationProjet`)
- **Colonnes clés :** `affectation_projet_id`, `apprenant_id`, `etats_realisation_projet_id`, `note_cache`, `bareme_cache`, `cache_est_valide_prototype_premier_essai`, `reference`.
- **Scope Global :** `apprenant_actif` filtre uniquement les apprenants actifs.
- **Format `reference` :** `{affectationProjet->reference}-{apprenant->reference}`.

## 3. Autres Entités
- `LivrablesRealisation`, `EtatsRealisationProjet`, `Validation`, `WorkflowProjet`.
