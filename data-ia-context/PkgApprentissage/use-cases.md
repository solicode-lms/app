# `PkgApprentissage` — Cas d'Utilisation

## Acteurs
- **Formateur / Apprenant :** Consulte l'état d'acquisition des compétences, UA et micro-compétences.
- **Système (`JobManager`) :** Recalcule en cascade la progression depuis les tâches et prototypes validés.

## Cas d'Utilisation Principaux
- **UC-01 — Propager les validations en cascade :** Mettre à jour `RealisationMicroCompetence`, `RealisationUa` puis `RealisationCompetence` et `RealisationModule`.
- **UC-02 — Consulter la progression APC :** Visualiser les états d'acquisition aux 5 paliers pédagogiques.
