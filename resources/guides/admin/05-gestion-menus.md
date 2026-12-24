# Étape 5 — Gestion des Menus par Rôle {#gestion-menus}

> **Rôle cible :** `admin` *(Responsable de Formation / Administration)* · **Publication :** SoliLMS (aide contextuelle `?`)

## Comprendre le modèle `MenuRegistry` actif par défaut
- Chaque rôle officiel (`apprenant`, `formateur`, `admin-formateur`, `evaluateur`, `surveillant-general`, `chercheur`, `admin`, `root`) possède un menu métier dans **`MenuRegistry`**.
- Ces entrées officielles sont **actives par défaut** (`is_active = Oui`) et synchronisées sans écraser vos personnalisations (`is_custom = Oui`).
- Exemple : le rôle `apprenant` garde un menu simple de `4` entrées (`Tableau de bord`, `Mes Projets`, `Mes Tâches`, `Mes notes et Modules`).

## Initialiser, Découvrir ou Réinitialiser un rôle
- Choisissez **Tous les rôles** ou un **rôle précis** dans le sélecteur en haut à droite, puis lancez l'action voulue :
  - **Initialiser :** crée ou met à jour les entrées par défaut depuis `MenuRegistry` (pour tous les rôles ou pour le rôle choisi) et préserve vos réglages `is_custom = Oui`.
  - **Découvrir :** scanne les permissions `index-*` du rôle choisi et ajoute les écrans manquants hors `MenuRegistry`. Pour un rôle officiel, ces nouveaux écrans et groupes sont créés **inactifs (`is_active = Non`)** afin de ne pas surcharger la barre latérale. Pour un rôle personnalisé, ils sont créés actifs (`is_active = Oui`).
  - **Réinitialiser :** disponible uniquement pour les rôles définis dans `MenuRegistry`. Restaure les libellés, icônes et ordres par défaut (`is_custom = Non`) et désactive (`is_active = Non`) toute entrée ajoutée hors modèle.

## Éditer, organiser en groupes et réordonner
- **Groupes et sous-menus (`parent_id`) :** rattachez une entrée à un groupe racine du même rôle (`parent_id`). Si vous activez un sous-menu alors que son groupe parent est inactif, le groupe devient actif automatiquement.
- **Paramètres de route (`route_params`) :** renseignez un JSON optionnel (ex. `{"action":"edit","id":"{auth_id}"}`) pour passer des paramètres dynamiques à la route.
- **Icône et libellé :** saisissez la classe FontAwesome dans `Icône` (aperçu en direct à gauche du champ) ou double-cliquez sur le libellé, l'ordre ou le statut `Actif` dans le tableau pour modifier en ligne.
- **Ordre d'affichage :** glissez-déposez les lignes par la poignée `#` pour réordonner immédiatement les entrées dans la base et dans le menu latéral.
