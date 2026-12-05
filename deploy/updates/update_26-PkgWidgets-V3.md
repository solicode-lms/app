# Déploiement Mise à Jour 26 : Refonte `PkgWidgets` V3 (`widgets` + `widget_utilisateurs`)

## 1. Build Frontend Vite (`gapp-ui`)

### En local (Windows)
```bash
npm run build
```

### En production (Serveur Linux)
```bash
npm ci
npm run build
```

---

## 2. Migration BDD (`PkgWidgets`)

> Supprime `widget_operations`, `widget_types`, `section_widgets` et les colonnes `type_id`, `operation_id`, `section_widget_id`, `parameters` sur `widgets`, tout en conservant les widgets existants et les préférences `widget_utilisateurs`.

### En local (Windows)
```bash
php artisan migrate
```

### En production (Serveur Linux)
```bash
sudo php artisan migrate
```

---

## 3. Synchronisation des Widgets, Seeders & Permissions

### En local (Windows)
```bash
php artisan db:seed --class="Modules\PkgWidgets\Database\Seeders\WidgetSeeder"
php artisan db:seed --class="Modules\PkgWidgets\Database\Seeders\WidgetUtilisateurSeeder"
php artisan view:clear
php artisan cache:clear
```

### En production (Serveur Linux)
```bash
sudo php artisan db:seed --class="Modules\PkgWidgets\Database\Seeders\WidgetSeeder"
sudo php artisan db:seed --class="Modules\PkgWidgets\Database\Seeders\WidgetUtilisateurSeeder"
sudo php artisan optimize:clear
```

---

## 4. Synchronisation depuis l'Interface Web
- Ouvrir `/admin/PkgWidgets/widgets` puis cliquer sur **Synchroniser depuis le code** pour charger automatiquement tout nouveau widget PHP déclaré dans `WidgetRegistry`.
