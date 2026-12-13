# Déploiement Mise à Jour 25 : Consolidé des 4 derniers jours (V3, `PkgBlog`, `PkgWidgets`, Import Web & Typologie Tuto/UA)

## 1. Résumé des changements inclus
- **Socle Frontend V3 & Tailwind (`gapp-ui`) :**
  - Ajout d'Alpine.js sans CDN, build Vite des assets V3 (`admin-v3`, `gapp-ui`).
  - Ajout de `./modules/**/*.blade.php` dans `tailwind.config.js` pour corriger le CSS de la page d'accueil publique (`/`).
- **Package `PkgBlog` :**
  - Création des tables, seeders et permissions (`Categorie`, `Tag`, `Article`).
- **Refonte `PkgWidgets` V3 (Itérations 1 & 2) :**
  - Suppression de `widget_operations`, `widget_types`, `section_widgets` et des colonnes obsolètes sur `widgets` ; ajout de `definition_metier` et `formule_label` (avec suppression de `model_id`).
  - Ajout du statut `EN_EVALUATION` (`workflow_taches`, `etat_realisation_taches`), du rôle `surveillant-general` et du rôle `chercheur` (`DefaultChercheurPermission`).
  - Suppression complète du Tableau de bord V2 (`config/dashboard.php`, contrôleurs/vues V2) et de la table `snapshot_indicateur_recherches`.
- **`PkgSessions`, `PkgCompetences` & `PkgRealisationTache` :**
  - Ajout des colonnes `type_chapitre` (`default('tuto-isole')`) sur `chapitres` et `type_ua` (`default('ua-tuto')`) sur `unite_apprentissages` (avec `TypeChapitreEnum` et `TypeUaEnum` traduits dans `lang/fr`).
  - Importation CSV depuis le Web (`N1`, `N2`, `N3`) avec page de prévisualisation (ajouts, modifications, suppressions + détection des erreurs CSV et protection des sessions liées à des projets) sur `/admin/PkgSessions/sessionFormations`.
  - Adaptation V3 de `AlignementUaController` (JSON stateless + filtre `uaNonAlignee` à la création).
  - Affichage du type de tutoriel traduit dans `RealisationTache` (`TableUI`) et à la création des tâches de Projet.

---

## 2. Dépendances Frontend & Build Vite

> **Note :** `public/build/` est versionné dans Git. En production, aucun `npm ci` ni `npm run build` n'est nécessaire si le build a été poussé depuis le poste local.

### En local (Windows — avant commit si `alpinejs` n'est pas encore installé)
```powershell
npm install
npm run build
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

## 4. Seeders (Ordre obligatoire)

> **Note :** `CategorieSeeder` et `TagSeeder` doivent être exécutés avant `ArticleSeeder`.

### En local (Windows PowerShell)
```powershell
php artisan db:seed --class="Modules\Core\Database\Seeders\Base\BaseSysModuleSeeder"
php artisan db:seed --class="Modules\PkgBlog\Database\Seeders\CategorieSeeder"
php artisan db:seed --class="Modules\PkgBlog\Database\Seeders\TagSeeder"
php artisan db:seed --class="Modules\PkgBlog\Database\Seeders\ArticleSeeder"
php artisan db:seed --class="Modules\PkgWidgets\Database\Seeders\WidgetSeeder"
php artisan db:seed --class="Modules\PkgWidgets\Database\Seeders\WidgetUtilisateurSeeder"
php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultChercheurPermission"
php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultFormateurPermission"
php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultApprenantPermission"
php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultAdminPermission"
```

### En production (Serveur Linux)
```bash
sudo php artisan db:seed --class="Modules\Core\Database\Seeders\Base\BaseSysModuleSeeder"
sudo php artisan db:seed --class="Modules\PkgBlog\Database\Seeders\CategorieSeeder"
sudo php artisan db:seed --class="Modules\PkgBlog\Database\Seeders\TagSeeder"
sudo php artisan db:seed --class="Modules\PkgBlog\Database\Seeders\ArticleSeeder"
sudo php artisan db:seed --class="Modules\PkgWidgets\Database\Seeders\WidgetSeeder"
sudo php artisan db:seed --class="Modules\PkgWidgets\Database\Seeders\WidgetUtilisateurSeeder"
sudo php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultChercheurPermission"
sudo php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultFormateurPermission"
sudo php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultApprenantPermission"
sudo php artisan db:seed --class="Modules\PkgAutorisation\Database\Seeders\DefaultAdminPermission"
```

---

## 5. Nettoyage des Caches & Permissions

### En local (Windows)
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

## 6. Actions Post-Déploiement dans l'Interface Web
- **Widgets (`PkgWidgets`) :** Se connecter en `root` (`Admin Technique`), ouvrir `/admin/PkgWidgets/widgets` et cliquer sur **Synchroniser depuis le code** / **Initialiser les nouveaux widgets** (`POST /admin/PkgWidgets/widgets/sync-from-code`). Si les 9 widgets `recherche` existaient déjà avant la création du rôle `chercheur`, cocher `chercheur` (et `admin` si besoin) sur ces widgets.
- **Sessions & Compétences (`PkgSessions`) :** Ouvrir `/admin/PkgSessions/sessionFormations` et utiliser **Import Web** (`N1`, `N2` ou `N3`) si une synchronisation avec les dépôts GitHub Pages est nécessaire.



