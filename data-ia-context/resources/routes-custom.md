# Mécanisme Transverse : Routes Custom (`*.custom.php`)

Utilisé lorsque des endpoints métier sortent du CRUD généré par Gapp.

- **Emplacement :** `modules/Pkg[Nom]/Routes/[pkg].custom.php` (chargé en priorité avant `*Route.php`).
- **Permissions :** Ajouter `/** @DynamicPermissionIgnore */` sur les nouvelles méthodes de contrôleur si nécessaire, et déclarer les permissions Spatie via un seeder dédié.
