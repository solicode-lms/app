# UI & Paramétrage : `PkgAbsences` (`100 %` V3 `ActiveUI`)

## 1. Routes Personnalisées (`Routes/pkgAbsences.custom.php`)
- **Apprenant :** `presences.checkActive`, `presences.confirmerMaPresence`.
- **Formateur :** `emploiTemps.cloner`, `emploiTemps.activer`, `presences.changerStatut`, `seancePlannings.aConfirmer`, `seancePlannings.creerEtConfirmer`, `seancePlannings.confirmer`, `seanceFormations.validerConfirmes`, `marquerTousPresents`, `marquerTousAbsents`, `forcerConfirmation`, `cloturer`, `reouvrir`.

## 2. Architecture V3 `ActiveUI`, Polling & Modales Globales
- **Entités migrées (`100 %` V3) :** `PresenceTacheAbsence` (`embedded_crud`), `Presence`, `SeanceFormation`, `SeancePlanning`, `EmploiTemp` (`full_crud`). Archive V1 dans `_archive/v1/PkgAbsences/`.
- **Polling natif V3 :** `$tableRefreshInterval = 3000` sur `PresenceService`, `SeanceFormationService`, `SeancePlanningService`, `EmploiTempService` via `AutoRefreshController` + empreinte `getRefreshVersionHash()` (incluant `SeanceFormation`/`Presence` `updated_at`).
- **Filtres stateless (`applyOwnershipScope` + `filter`) :**
  - `PresenceFilterTrait` (`date_debut`/`date_fin` via `custom/_secondary_actions.blade.php`, `statut_calcule`).
  - `SeanceFormationFilterTrait` (`date_seance`, `date_debut`/`date_fin` + raccourcis dans `custom/_secondary_actions.blade.php`, `etat_seance`, `mode_creation`).
  - `EmploiTempFilterTrait` (`etat_actif`, `gestion_auto`).
- **Pages métier dédiées `show` (`ActiveUI`) :** `seanceFormation/custom/show.blade.php` (Feuille d'appel avec compteurs live et grille `Presence` `isMany`) et `emploiTemp/custom/show.blade.php` (Fiche créneaux avec `SeancePlanning` `isMany`). Requête AJAX JSON renvoie `parent::show()`.
- **Modales globales (`layouts/admin-tw.blade.php`) :** `presence/custom/_startup_modal.blade.php` (`120 s` apprenant) et `seancePlanning/custom/_confirm_modal.blade.php` (formateur) réécrites en Alpine.js + `fetch` (`0` Bootstrap/jQuery).
- **`DataCalcul` (`array $data : array`) :** `SeanceFormationService::dataCalcul()` (`groupe_label`, `creneau_label`, `code_seance_calcule`) et `EmploiTempService::dataCalcul()` (`titre`, `date_debut`, `date_fin` `31/07`, `formateur_id`, `est_actif`).

## 3. Permissions Spatie (`PkgAbsencesPermissionsSeeder`)
- `formateur` : édition `EmploiTemp`, `SeancePlanning`, `SeanceFormation` ; lecture + `export-presence` + `presences.changerStatut` sur `Presence`.
- `apprenant` : lecture sur `Presence`.
- `admin` / `admin-formateur` : aucun droit attribué directement par `PkgAbsencesPermissionsSeeder`.
