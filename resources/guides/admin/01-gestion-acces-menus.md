# Étape 1 — Gérer les Comptes, Rôles & Catalogue Widgets {#gestion-acces-menus}

> **Rôle cible :** `admin` *(Responsable de Formation / Administration)* · **Publication :** SoliLMS (aide contextuelle `?`)

## Gérer les comptes utilisateurs et les rôles
- Créez les comptes utilisateurs (`User`) et contrôlez l'obligation de changer le mot de passe provisoire à la première connexion (`must_change_password`).
- Rattachez chaque formateur à ses spécialités et à ses **`Groupe`**.
- Attribuez les rôles officiels (`admin`, `admin-formateur`, `formateur`, `evaluateur`, `surveillant-general`, `apprenant`, `chercheur`, `root`, `gapp`).
- Pour les utilisateurs multi-rôles, rappelez qu'ils peuvent isoler un seul rôle actif grâce au sélecteur de rôle dans l'en-tête.

## Configurer les permissions et le Catalogue Widgets
- Configurez les permissions d'accès aux écrans par domaine fonctionnel (`FeatureDomain` / `Feature`), plutôt que permission par permission.
- Pour organiser les entrées du menu latéral par rôle (`Initialiser`, `Découvrir`, `Réinitialiser`, groupes et ordre), consultez l'étape dédiée : **Gestion des Menus par Rôle (`#gestion-menus`)**.
- Administrez le **Catalogue des Widgets** (`PkgWidgets`) : synchronisez les widgets depuis le code, vérifiez les rôles autorisés (`role_widget`) et contrôlez la section et la visibilité par défaut.
