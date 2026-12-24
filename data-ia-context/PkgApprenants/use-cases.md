# `PkgApprenants` — Cas d'Utilisation

## Acteurs
- **Admin / Formateur :** Gère les apprenants, groupes et sous-groupes.
- **Système (Widgets) :** Consomme les indicateurs d'activité des apprenants.

## Cas d'Utilisation Principaux
- **UC-01 — Inscrire et gérer un apprenant :** Créer `Apprenant` avec compte `User` (`Role::APPRENANT_ROLE`) et mot de passe chiffré par défaut.
- **UC-02 — Consulter les apprenants inactifs :** Neutraliser le Global Scope `inactif` via `find($id)` ou filtre explicite `actif`.
- **UC-03 — Organiser groupes et sous-groupes :** Affecter des apprenants à un `Groupe` ou `SousGroupe` par lot.
- **UC-04 — Suivre la charge de tâches :** Exploiter les 5 sources (`apprenantSansTacheEnCours`, `apprenantAvecTacheEnCours`, `apprenantAvecTacheAFaire`, `apprenantSansTacheAFaire`, `apprenantSansTacheTerminee7Jours`).
