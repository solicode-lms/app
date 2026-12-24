# `PkgQcm` — Cas d'Utilisation

## Acteurs
- **Formateur :** Crée les QCM, alimente la banque de questions et affecte un QCM à un projet.
- **Système :** Calcule la note et synchronise les évaluations associées via `JobManager`.

## Cas d'Utilisation Principaux
- **UC-01 — Concevoir un QCM et ses questions :** Définir durée, barème, questions liées aux chapitres et pondération des propositions.
- **UC-02 — Affecter un QCM à un projet :** Créer un `AffectationQcmProjet`.
- **UC-03 — Évaluer les réalisations QCM :** Calculer la note obtenue et déclencher `evaluerUaPrototypes` via Observer + `JobManager`.
