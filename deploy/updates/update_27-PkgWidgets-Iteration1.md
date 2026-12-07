# Mise à jour `update_27` — `PkgWidgets` Itération 1 (`W-01` à `W-06` & Socle Fiabilité)

## Résumé des changements BDD
- `widgets` : ajout des colonnes `definition_metier` (`text`, nullable) et `formule_label` (`string`, nullable), puis suppression de `model_id` (`sys_models`).
- `workflow_taches` & `etat_realisation_taches` : ajout du statut `EN_EVALUATION` (également dans `modules/PkgRealisationTache/Database/data/workflowTaches.csv`) et synchronisation pour les formateurs.
- `roles` & `role_has_permissions` : ajout du rôle `surveillant-general` (également dans `modules/PkgAutorisation/Database/data/roles.csv`) avec les permissions `PkgAbsences` et `PkgWidgets`.

## Commandes de déploiement (Serveur / Local)

### 1. Exécuter les migrations
```bash
php artisan migrate
```

### 2. Nettoyer les caches Laravel et vues Blade
```bash
php artisan optimize:clear
php artisan view:clear
php artisan permission:cache-reset
```

### 3. Synchroniser le catalogue des widgets (après déploiement du code)
- Se connecter en `root` (`Admin Technique`), ouvrir `/admin/PkgWidgets/widgets` et cliquer sur **Synchroniser depuis le code** (`POST /admin/PkgWidgets/widgets/sync-from-code`).

### 4. Commandes PowerShell (Windows local)
```powershell
php artisan migrate; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
php artisan view:clear; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
php artisan permission:cache-reset
```
