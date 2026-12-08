# Mise à jour `update_28` — `PkgWidgets` Itération 2 (`IND-100` à `IND-108` & Rôle `chercheur`)

## Résumé des changements BDD
- `roles` & `role_has_permissions` : ajout du rôle `chercheur` (également dans `modules/PkgAutorisation/Database/data/roles.csv` et `DefaultChercheurPermission.php`) avec les permissions de consultation du tableau de bord `PkgWidgets`.
- `snapshot_indicateur_recherches` : nouvelle table `Hist-N3` / `Hist-N4` pour l'archivage daté des 9 indicateurs de recherche avec colonne `reference` unique et clés étrangères (`annee_formations`, `filieres`, `groupes`, `projets`).

## Commandes de déploiement (Serveur / Local)

### 1. Exécuter les migrations
```bash
php artisan migrate
```

### 2. Appliquer le seeder du rôle et des permissions Chercheur
```bash
php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultChercheurPermission"
```

### 3. Nettoyer les caches Laravel et vues Blade
```bash
php artisan optimize:clear
php artisan view:clear
php artisan permission:cache-reset
```

### 4. Synchroniser le catalogue des widgets (après déploiement du code)
- Se connecter en `root` (`Admin Technique`), ouvrir `/admin/PkgWidgets/widgets` et cliquer sur **Synchroniser depuis le code** (`POST /admin/PkgWidgets/widgets/sync-from-code`).

### 5. Vérifier la planification mensuelle des instantanés (`Hist-N3`/`Hist-N4`)
```bash
php artisan schedule:list
```

### 6. Commandes PowerShell (Windows local)
```powershell
php artisan migrate; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultChercheurPermission"; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
php artisan view:clear; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
php artisan permission:cache-reset
```
