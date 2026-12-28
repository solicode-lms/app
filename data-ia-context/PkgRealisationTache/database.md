# `PkgRealisationTache` — Structure Base de Données

- **`realisation_taches` (`RealisationTache` extends `BaseRealisationTache`) :** `tache_id`, `realisation_projet_id`, `etat_realisation_tache_id`, `date_debut`, `date_fin`, `is_live_coding`, `is_parallel_allowed` *(booléen autorisant une tâche parallèle hors alerte W-03)*, `reference`.
  - Eager loading : `tache.livrables`, `realisationProjet.apprenant`, `etatRealisationTache`, `livrablesRealisations`.
  - Global Scope : `apprenant_actif` ; attribut dynamique `formateur_name`.
  - Relations : `belongsTo(Tache)` *(PkgCreationTache)*, `belongsTo(RealisationProjet)` *(PkgRealisationProjets)*, `belongsTo(EtatRealisationTache)`, `hasMany(CommentaireRealisationTache)`, `hasMany(HistoriqueRealisationTache)`, `hasMany(RevisionTache)`, `hasMany(LiveCoding)`, `hasMany(Remediation)` *(sur table `suivi_accompagnements`)*.
- **`tache_affectations` (`TacheAffectation`) :** `tache_id`, `affectation_projet_id`, `pourcentage_realisation_cache`, `seuil_live_coding`, `apprenant_live_coding_cache`, `date_fin_live_coding_collectif` (datetime nullable), `reference`.
- **`workflow_taches` & `etat_realisation_taches` (`WorkflowTache`, `EtatRealisationTache`) :** Statuts du workflow dont `BESOIN_AIDE` (*« Besoin d'aide »*, `is_editable_only_by_formateur = false`).
- **Tables associées :** `historique_realisation_taches`, `commentaire_realisation_taches`, `revision_taches`, `live_codings`.
