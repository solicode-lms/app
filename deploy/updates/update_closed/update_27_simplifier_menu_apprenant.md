# Mise à jour 27 — Simplification du menu de l'apprenant

## Objectif de la mise à jour
- Réduire le menu latéral du rôle `apprenant` à 4 entrées : `Tableau de bord`, `Mes Projets`, `Mes Tâches` et `Mes notes et Modules`.
- Attribuer la permission `index-realisationModule` au rôle `apprenant`.
- Désactiver les anciennes entrées non personnalisées retirées de `MenuRegistry` (`menu:apprenant:mes-competences`, `menu:apprenant:mon-profil`) tout en conservant les personnalisations Admin (`is_custom = true`).
- Harmoniser les 4 raccourcis de la barre supérieure gauche (`left-navbar`) pour le rôle `apprenant` avec les libellés `Tableau de bord`, `Mes Projets`, `Mes Tâches` et `Mes notes et Modules`.

## Procédure en environnement local
- Récupérer le code :
  - `git pull origin main`
- Synchroniser les menus et la permission `index-realisationModule` :
  - `php artisan db:seed --class="Modules\Core\Database\Seeders\MenuItemSeeder"`
- Nettoyer les caches Laravel et Spatie :
  - `php artisan optimize:clear`
  - `php artisan view:clear`
  - `php artisan permission:cache-reset`

## Procédure en production
- Passer dans le dossier de l'application puis récupérer le code :
  - `git pull origin main`
- Exécuter le seeder de synchronisation des menus :
  - `php artisan db:seed --class="Modules\Core\Database\Seeders\MenuItemSeeder"`
- Optionnel : si les permissions par défaut du rôle `apprenant` doivent être réinitialisées, exécuter aussi :
  - `php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultApprenantPermission"`
- Vider tous les caches après la mise à jour :
  - `php artisan optimize:clear`
  - `php artisan view:clear`
  - `php artisan permission:cache-reset`
