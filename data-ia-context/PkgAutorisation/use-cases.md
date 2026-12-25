# `PkgAutorisation` — Cas d'Utilisation

## Acteurs
- **Root / Admin :** Gère les comptes (`User`), rôles (`Role`), permissions (`Permission`) et profils (`Profile`). `root` dispose en plus de l'accès temporaire (20 s) et de la modification de `user_id` sur `Profile`.
- **Utilisateurs métier (`formateur`, `admin-formateur`, `evaluateur`, `surveillant-general`, `apprenant`, `chercheur`) :** Accèdent uniquement à leur propre `Profile` pour mettre à jour leurs informations et changer leur mot de passe initial.

## Cas d'Utilisation Principaux
- **UC-A01 / A02 — Gérer les comptes & réinitialiser le mot de passe :** Création/édition `User` V3, affectation de rôles, réinitialisation à `12345678` (`must_change_password = true`).
- **UC-A03 / A04 / A05 — Gérer les rôles et permissions :** Sélection des fonctionnalités par module (`SysModule -> FeatureDomain -> Feature`) synchronisant automatiquement les permissions Spatie et affectation aux utilisateurs (`model_has_roles`), avec gestion des menus par rôle dans l'onglet `MenuItem`.
- **UC-U02 — Changement obligatoire du mot de passe :** `CheckDynamicPermission` redirige vers `profiles.index?modal=edit&id=<profile_id>` ; `ProfileService::update()` valide `old_password`, bloque `'12345678'` et l'ancien mot de passe, puis passe `must_change_password` à `false`.
- **UC-U03 — Consulter et modifier son profil :** Accès direct via le lien profil ou le menu `Mon Profil` (`{auth_profile_id}`), isolé par `OwnedByUser` pour les rôles non-admin.
