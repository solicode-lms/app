# Déploiement du package PkgAbsences (Gestion des présences et absences)

## 1. Création des Tables

### En local (Windows)
```bash
php artisan migrate
```

### En production (Serveur Linux)
```bash
sudo php artisan migrate
```

## 2. Insertion du Module, des Contrôleurs/Features et des Droits d'Accès

### En local (Windows)
```bash
php artisan db:seed --class=Modules\Core\Database\Seeders\Base\BaseSysModuleSeeder
php artisan db:seed --class=Modules\PkgAbsences\Database\Seeders\PkgAbsencesPermissionsSeeder
```

*(Optionnel : exécution individuelle des seeders Gapp)*

```bash
php artisan db:seed --class=Modules\PkgAbsences\Database\Seeders\EmploiTempSeeder
php artisan db:seed --class=Modules\PkgAbsences\Database\Seeders\SeancePlanningSeeder
php artisan db:seed --class=Modules\PkgAbsences\Database\Seeders\SeanceFormationSeeder
php artisan db:seed --class=Modules\PkgAbsences\Database\Seeders\PresenceSeeder
```

### En production (Serveur Linux)
```bash
sudo php artisan db:seed --class=Modules\\Core\\Database\\Seeders\\Base\\BaseSysModuleSeeder
sudo php artisan db:seed --class=Modules\\PkgAbsences\\Database\\Seeders\\PkgAbsencesPermissionsSeeder
```

*(Optionnel : exécution individuelle des seeders Gapp)*

```bash
sudo php artisan db:seed --class=Modules\\PkgAbsences\\Database\\Seeders\\EmploiTempSeeder
sudo php artisan db:seed --class=Modules\\PkgAbsences\\Database\\Seeders\\SeancePlanningSeeder
sudo php artisan db:seed --class=Modules\\PkgAbsences\\Database\\Seeders\\SeanceFormationSeeder
sudo php artisan db:seed --class=Modules\\PkgAbsences\\Database\\Seeders\\PresenceSeeder
```

## 3. Répartition des Droits d'Accès (Formateur et Apprenant uniquement)

> **Note :** Aucun droit d'accès n'est attribué aux rôles `admin` et `admin-formateur`.

### Formateur (`formateur`)
- `EmploiTemp` — Édition
- `SeancePlanning` — Édition
- `SeanceFormation` — Édition
- `Presence` — Lecture (`index-presence`, `show-presence`, `getData-presence`) + Export (`export-presence`) *(la création, modification et suppression directes de présence sont désactivées ; l'appel d'absence passe par les actions rapides dédiées)*

### Apprenant (`apprenant`)
- `Presence` — Lecture
