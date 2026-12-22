# Déploiement Mise à Jour 26 : `T-005` — Sélecteur Multi-Rôles & Menus Dynamiques par Rôle (`menu_items`)

## 1. Résumé des changements inclus
- **Sélecteur Multi-Rôles UI (`ActiveRoleService`, `ActiveRoleController`) :**
  - Sélecteur dans l'Aside (`.user-panel`) pour les utilisateurs ayant `>= 2` rôles (`Tous mes rôles` ou rôle isolé) et badge indicateur discret en Top lorsqu'un rôle est isolé.
  - Filtrage UI strict des menus, widgets (`WidgetUtilisateurService`, `AbstractWidget`) et filtres (`WidgetFilterContext`) sans retirer les permissions serveur réelles.
- **Menus dynamiques par rôle (`Core::MenuItem`, `MenuRegistry`, `MenuItemService`) :**
  - Nouvelle table `menu_items` (`role_id`, `parent_id`, `sys_module_id`, `ordre`, `is_active`, `is_custom`, `reference`).
  - Seeder automatique `MenuItemSeeder` (`$order = 1100`) et CRUD Admin V3 sur `/admin/Core/menuItems` (filtres, édition inline, glisser-déposer, **Synchroniser depuis le code**, **Générer pour un rôle**).

---

## 2. Récupération du Code & Assets

> **Note :** `public/build/` est déjà versionné dans Git. Aucun `npm install` ni `npm run build` n'est nécessaire sur le serveur de production.

### En production (Serveur Linux)
```bash
git pull origin main
```

---

## 3. Migrations BDD

### En local (Windows PowerShell)
```powershell
php artisan migrate
```

### En production (Serveur Linux)
```bash
sudo php artisan migrate
```

---

## 4. Seeder Initial (`menu_items` & Permissions)

> **Note :** Lors d'une nouvelle installation (`php artisan db:seed` ou `php artisan migrate --seed`), `DatabaseSeeder` exécute automatiquement `MenuItemSeeder` (`$order = 1100`) après `SysModuleSeeder`, `RoleSeeder` et les seeders de permissions (`<= 1002`).

### En local (Windows PowerShell)
```powershell
php artisan db:seed --class="Modules\Core\Database\Seeders\MenuItemSeeder"
```

### En production (Serveur Linux)
```bash
sudo php artisan db:seed --class="Modules\Core\Database\Seeders\MenuItemSeeder"
```

---

## 5. Nettoyage des Caches & Permissions

### En local (Windows PowerShell)
```powershell
php artisan optimize:clear
php artisan view:clear
php artisan permission:cache-reset
```

### En production (Serveur Linux)
```bash
sudo php artisan optimize:clear
sudo php artisan view:clear
sudo php artisan permission:cache-reset
```

---

## 6. Permissions Créées & Alternative Interface Web

- **7 permissions créées automatiquement** par `MenuItemSeeder` / `MenuItemService::syncFromCode()` et attribuées au rôle `admin` :
  - `index-menuItem`, `show-menuItem`, `create-menuItem`, `store-menuItem`, `edit-menuItem`, `update-menuItem`, `destroy-menuItem`.
- **Alternative via l'Interface Web :** Se connecter en `root` ou `admin`, ouvrir `/admin/Core/menuItems`, puis cliquer sur **Synchroniser depuis le code** (`POST /admin/Core/menuItems/sync-from-code`) pour créer les menus manquants sans écraser les personnalisations existantes.
