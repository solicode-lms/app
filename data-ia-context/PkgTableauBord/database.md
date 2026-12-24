# `PkgTableauBord` — Structure Base de Données

- **`bordereaux_officiels` (`BordereauxOfficiel`) :** Lié à `anneeFormation`, `filiere`, `module` *(PkgFormation)*.
- **`remediations` (`Remediation`) :** Lié à `apprenant` *(PkgApprenants)*, `formateur` *(PkgFormation)*, `competence` *(PkgCompetences)*.
- **`log_activite_formateurs` (`LogActiviteFormateur`) :** Lié à `formateur` *(PkgFormation)*, `user` *(PkgAutorisation)*.

