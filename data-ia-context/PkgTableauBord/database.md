# `PkgTableauBord` — Structure Base de Données

- **`bordereaux_officiels` (`BordereauxOfficiel`) :** Lié à `anneeFormation`, `filiere`, `module` *(PkgFormation)*.
- **`suivi_accompagnements` (`Remediation`, ex-`remediations`) :** `realisation_tache_id` *(PkgRealisationTache)*, `formateur_id` *(PkgFormation)*, `type_remediation`, `diagnostic`, `constat_accompagnement`, `est_resolu` (synchronisé), `est_traite` (défaut `false`), `traite_le` (datetime nullable), `reference`.
- **`log_activite_formateurs` (`LogActiviteFormateur`) :** Lié à `formateur` *(PkgFormation)*, `user` *(PkgAutorisation)*.
