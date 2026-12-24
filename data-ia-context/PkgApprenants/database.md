# `PkgApprenants` — Structure Base de Données

- **`apprenants` (`Apprenant` extends `BaseApprenant`) :** `matricule`, `nom`, `prenom`, `nom_arab`, `prenom_arab`, `email`, `tele_num`, `date_naissance`, `cne`, `cin`, `actif`, `user_id`, `niveaux_scolaire_id`, `nationalite_id`, `reference`.
  - Relations : `belongsTo(User)`, `belongsToMany(Groupe, 'apprenant_groupe')`, `belongsTo(NiveauxScolaire)`, `belongsTo(Nationalite)`, `hasMany(RealisationTache)` *(PkgRealisationTache)*, `hasMany(AffectationProjet)` *(PkgRealisationProjets)*.
  - Global Scope : `inactif` filtre `actif = true` par défaut.
- **`groupes` (`Groupe` extends `BaseGroupe`) :** `code`, `nom`, `description`, `filiere_id`, `annee_formation_id`, `reference`.
  - Relations : `belongsTo(Filiere)`, `belongsTo(AnneeFormation)`, `belongsToMany(Apprenant, 'apprenant_groupe')`, `belongsToMany(Formateur, 'formateur_groupe')`, `hasMany(SousGroupe)`.
- **`sous_groupes` (`SousGroupe` extends `BaseSousGroupe`) :** `nom`, `groupe_id`, `reference`.
  - Relations : `belongsTo(Groupe)`, `belongsToMany(Apprenant, 'apprenant_sous_groupe')`.
- **Référentiels :** `NiveauxScolaire`, `Nationalite`.
