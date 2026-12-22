# T-005 — Menus dynamiques par rôle (`menu_items`)

## 1. Migration base de données

```bash
php artisan migrate
```

## 2. Synchronisation initiale des menus et permissions

Depuis l'écran Admin (`Core -> Menus par rôle`, bouton **Synchroniser depuis le code**) ou via Tinker :

```bash
php artisan view:clear
php artisan tinker --execute="app(\Modules\Core\Services\MenuItemService::class)->syncFromCode();"
```

## 3. Permissions créées automatiquement par `syncFromCode()`

- `index-menuItem`, `show-menuItem`, `create-menuItem`, `store-menuItem`, `edit-menuItem`, `update-menuItem`, `destroy-menuItem` (attribuées au rôle `admin`).
