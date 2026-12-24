# `PkgQcm` — Structure Base de Données

- **`qcms` (`Qcm`) :** Durée limite, barème, rattachement module/projet, `formateur_id`. Relations : `questions`, `affectationQcmProjets`, `formateur`.
- **`questions` (`Question`) :** Questions à choix unique/multiple. Relations : `qcm`, `propositionReponses`, `chapitre` *(PkgCompetences)*.
- **`proposition_reponses` (`PropositionReponse`) :** `texte`, `est_correcte`, `valeur`, `question_id`.
- **`realisation_qcms` (`RealisationQcm`) :** Sessions d'examen. Relations : `qcm`, `apprenant` *(PkgApprenants)*, `etatRealisationQcm`, `reponseQcms`.
- **Autres tables :** `affectation_qcm_projets`, `reponse_qcms`, `etat_realisation_qcms`.
