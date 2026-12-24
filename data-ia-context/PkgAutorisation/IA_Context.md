# `PkgAutorisation` — Contexte IA

## 1. Mission & Périmètre
Gestion de l'authentification, des comptes utilisateurs, des profils, des rôles et des permissions Spatie (`root`, `admin`, `surveillant-general`, `formateur`, `admin-formateur`, `evaluateur`, `apprenant`, `gapp`, `chercheur`).

## 2. Entités & Liens Inter-Packages
- **Modèles (`modules/PkgAutorisation/Models/`) :** `User`, `Profile`, `Role`, `Permission`.
- **Constantes de rôles (`Role.php` & `roles.csv`) :** `ADMIN_ROLE`, `ADMIN_FORMATEUR_ROLE`, `FORMATEUR_ROLE`, `EVALUATEUR_ROLE`, `SURVEILLANT_GENERAL_ROLE` (`surveillant-general`), `GAPP_ROLE`, `APPRENANT_ROLE`, `CHERCHEUR_ROLE` (`chercheur` + seeder `DefaultChercheurPermission`). Le rôle technique équivalent à Admin Technique est `root`.
- **Liens principaux :** `User` est lié à `PkgFormation::Formateur`, `PkgApprenants::Apprenant`, `PkgWidgets::WidgetUtilisateur` et `PkgTableauBord::LogActiviteFormateur`. `Role` est lié au pivot `role_widget` *(PkgWidgets)*.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v1](../cadres/gapp-crud-v1/cadre-gapp-crud-v1.md).
- **Mécanismes réutilisés :** `UserService` utilisé par `FormateurService` et `ApprenantService` pour la création synchronisée de comptes et `initPassword()`.

## 4. À Compléter via `ia-context-dev`
- Exécuter `/ia-context-dev` sur `PkgAutorisation` pour détailler `database.md` et `use-cases.md`.
