# Mise à jour `update_28` — `PkgWidgets` Itération 2 (`IND-100` à `IND-108` & Rôle `chercheur`)

## Résumé des changements BDD
- `roles` & `role_has_permissions` : ajout du rôle `chercheur` (également dans `modules/PkgAutorisation/Database/data/roles.csv` et `DefaultChercheurPermission.php`) avec les permissions de consultation du tableau de bord `PkgWidgets`.
- `snapshot_indicateur_recherches` : suppression de la table via la nouvelle migration `2026_12_08_000002_drop_snapshot_indicateur_recherches_table.php` (aucune modification des migrations déjà exécutées).
- Suppression complète du Tableau de bord V2 (`config/dashboard.php`, contrôleurs `TableauBord*Controller`, vues V2, layouts `admin-v2` / `sidebar-v2`).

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

### 4. Initialiser les nouveaux widgets (après déploiement du code)
- Se connecter en `root` (`Admin Technique`), ouvrir `/admin/PkgWidgets/widgets` et cliquer sur **Initialiser les nouveaux widgets** (`POST /admin/PkgWidgets/widgets/sync-from-code`). Les widgets déjà présents en BDD ne sont pas modifiés.
- Si les `9` widgets `recherche` existaient déjà avant la création du rôle `chercheur`, cocher `chercheur` (et `admin` si besoin) sur ces widgets dans `/admin/PkgWidgets/widgets`.

### 5. Commandes PowerShell (Windows local)
```powershell
php artisan migrate; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultChercheurPermission"; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
php artisan view:clear; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
php artisan permission:cache-reset
```
