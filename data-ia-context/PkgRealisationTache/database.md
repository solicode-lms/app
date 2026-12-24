# `PkgRealisationTache` — Structure Base de Données

- **`realisation_taches` (`RealisationTache` extends `BaseRealisationTache`) :** `tache_id`, `realisation_projet_id`, `etat_realisation_tache_id`, `date_debut`, `date_fin`, `is_live_coding`, `reference`.
  - Eager loading : `tache.livrables`, `realisationProjet.apprenant`, `etatRealisationTache`, `livrablesRealisations`.
  - Global Scope : `apprenant_actif` ; attribut dynamique `formateur_name`.
  - Relations : `belongsTo(Tache)` *(PkgCreationTache)*, `belongsTo(RealisationProjet)` *(PkgRealisationProjets)*, `belongsTo(EtatRealisationTache)`, `hasMany(CommentaireRealisationTache)`, `hasMany(HistoriqueRealisationTache)`, `hasMany(RevisionTache)`, `hasMany(LiveCoding)`.
- **`etat_realisation_taches` (`EtatRealisationTache`) :** Statuts de progression configurables par formateur et par défaut.
- **Tables associées :** `historique_realisation_taches`, `commentaire_realisation_taches`, `revision_taches`, `live_codings`.
