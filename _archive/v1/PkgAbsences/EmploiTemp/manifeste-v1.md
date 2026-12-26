# Manifeste Archive V1 — `PkgAbsences::EmploiTemp`

- **Date :** 2026-12-26
- **Nature Gapp cible (`generationMode`) :** `full_crud`
- **Ticket :** `T-044`

## Fichiers archivés
- `Models/EmploiTemp.php` : `$table`, casts, `seancePlannings()`, `generateReference()`.
- `Services/EmploiTempService.php` & `Services/Traits/EmploiTemp/*` : `dataCalcul()`, hooks dates/`est_actif`/`gestion_automatique_absence`, clôture autres emplois actifs, clonage, filtres.
- `Controllers/EmploiTempController.php` & `App/Requests/{,Base/}EmploiTempRequest.php` : scoping formateur, `activer`, `cloner`, `show` créneaux.
- `resources/views/emploiTemp/custom/{_index,_table,_fields,_show}.blade.php`, `Routes/pkgAbsences.custom.php`, `lang/fr/{emploiTemp,PkgAbsences}.php`.
