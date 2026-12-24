# `PkgFormation` — Cas d'Utilisation

## Acteurs
- **Admin :** Gère filières, modules, années de formation, spécialités et profils formateurs.
- **Formateur :** Consulte ses groupes et la liste de ses apprenants.

## Cas d'Utilisation Principaux
- **UC-01 — Gérer le référentiel académique :** Créer et maintenir `Filiere`, `Module` (`isHaveUa`, `masse_horaire`), `AnneeFormation` et `Specialite`.
- **UC-02 — Gérer les formateurs :** Créer `Formateur` avec compte `User` automatique (rôle `FORMATEUR_ROLE`, email `@ofppt-edu.ma`) et réinitialiser le mot de passe (`initPassword()`).
- **UC-03 — Résoudre l'année courante :** Calculer le millésime `YYYY-YYYY+1` (`01/09`–`31/08`) via `AnneeFormationService::getOrCreateFromDateInscription()`.
