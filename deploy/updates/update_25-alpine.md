# Déploiement Mise à Jour 25 : Socle Alpine.js V3 (`gapp-ui`) & Package `PkgBlog`

## 1. Dépendances Frontend & Build Vite (Alpine.js / `gapp-ui` — Sans CDN)

### En local (Windows)
```bash
npm install alpinejs
npm run build
```

### En production (Serveur Linux)
```bash
npm ci
npm run build
```

---

## 2. Création des Tables (`PkgBlog`)

### En local (Windows)
```bash
php artisan migrate
```

### En production (Serveur Linux)
```bash
sudo php artisan migrate
```

---

## 3. Insertion du Module, des Données CSV, Contrôleurs/Features et Permissions (`PkgBlog`)

> **Ordre obligatoire :** `CategorieSeeder` et `TagSeeder` doivent être exécutés avant `ArticleSeeder` afin que `categorie_reference` et `tags` soient résolus correctement.

### En local (Windows)
```bash
php artisan db:seed --class="Modules\Core\Database\Seeders\Base\BaseSysModuleSeeder"
php artisan db:seed --class="Modules\PkgBlog\Database\Seeders\CategorieSeeder"
php artisan db:seed --class="Modules\PkgBlog\Database\Seeders\TagSeeder"
php artisan db:seed --class="Modules\PkgBlog\Database\Seeders\ArticleSeeder"
```

### En production (Serveur Linux)
```bash
sudo php artisan db:seed --class="Modules\Core\Database\Seeders\Base\BaseSysModuleSeeder"
sudo php artisan db:seed --class="Modules\PkgBlog\Database\Seeders\CategorieSeeder"
sudo php artisan db:seed --class="Modules\PkgBlog\Database\Seeders\TagSeeder"
sudo php artisan db:seed --class="Modules\PkgBlog\Database\Seeders\ArticleSeeder"
```

---

## 4. Droits d'Accès (`PkgBlog`)

> **Note :** Les fonctionnalités et permissions (`Categorie`, `Tag`, `Article`) sont enregistrées par les seeders ci-dessus. Conformément aux conventions du projet, aucun droit n'est attribué automatiquement aux rôles `admin` ou `admin-formateur` sans validation explicite (le rôle `root` conserve l'accès complet par défaut).
