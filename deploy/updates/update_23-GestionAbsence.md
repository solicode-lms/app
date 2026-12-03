# Déploiement du package PkgAbsences (Gestion des présences et absences)

## 1. Création des Tables

```bash
php artisan migrate
```

```bash
sudo php artisan migrate
```

## 2. Insertion du Module, des Contrôleurs/Features et des Droits d'Accès

```bash
php artisan db:seed --class=Modules\\Core\\Database\\Seeders\\Base\\BaseSysModuleSeeder
php artisan db:seed --class=Modules\\PkgAbsences\\Database\\Seeders\\PkgAbsencesPermissionsSeeder
```

*(Optionnel : exécution individuelle des seeders Gapp)*

```bash
php artisan db:seed --class=Modules\\PkgAbsences\\Database\\Seeders\\EmploiTempSeeder
php artisan db:seed --class=Modules\\PkgAbsences\\Database\\Seeders\\SeancePlanningSeeder
php artisan db:seed --class=Modules\\PkgAbsences\\Database\\Seeders\\SeanceFormationSeeder
php artisan db:seed --class=Modules\\PkgAbsences\\Database\\Seeders\\PresenceSeeder
```

## 3. Répartition des Droits d'Accès (Formateur et Apprenant uniquement)

> **Note :** Aucun droit d'accès n'est attribué aux rôles `admin` et `admin-formateur`.

### Formateur (`formateur`)
- `EmploiTemp` — Édition
- `SeancePlanning` — Édition
- `SeanceFormation` — Édition
- `Presence` — Édition
- `Presence` — Export

### Apprenant (`apprenant`)
- `Presence` — Lecture
