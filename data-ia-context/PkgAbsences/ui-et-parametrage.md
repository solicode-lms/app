# UI & Paramétrage : `PkgAbsences`

## 1. Routes Personnalisées (`Routes/pkgAbsences.custom.php`)
- **Apprenant :** `presences.checkActive`, `presences.confirmerMaPresence`.
- **Formateur :** `emploiTemps.cloner`, `emploiTemps.activer`, `presences.changerStatut`, `seancePlannings.aConfirmer`, `seancePlannings.creerEtConfirmer`, `seancePlannings.confirmer`, `seanceFormations.validerConfirmes`, `marquerTousPresents`, `marquerTousAbsents`, `forcerConfirmation`, `cloturer`, `reouvrir`.

## 2. Filtres, Polling & Vues `custom/` (V1)
- **Polling TableUI :** `$tableRefreshInterval = 3000` sur `SeanceFormationService` et `PresenceService` (`1s` sur `presence/custom/_table.blade.php`).
- **Filtres :** `DateRange` unifié + raccourcis sur `seanceFormation/custom/_index.blade.php` ; filtre virtuel `statut_calcule` dans `PresenceFilterTrait`.
- **Modales démarrage (`layouts/admin.blade.php`) :** `presence/custom/_startup_modal.blade.php` (120 s apprenant) et `seancePlanning/custom/_confirm_modal.blade.php` (formateur).
- **`DataCalcul` :** `SeanceFormationService::dataCalcul()` pré-remplit `groupe_label`, `creneau_label`, `code_seance_calcule`.

## 3. Permissions Spatie (`PkgAbsencesPermissionsSeeder`)
- `formateur` : édition `EmploiTemp`, `SeancePlanning`, `SeanceFormation` ; lecture + `export-presence` + `presences.changerStatut` sur `Presence`.
- `apprenant` : lecture sur `Presence`.
- `admin` / `admin-formateur` : aucun droit attribué par ce seeder.
