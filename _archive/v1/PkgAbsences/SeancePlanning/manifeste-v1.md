# Manifeste Archive V1 — `PkgAbsences::SeancePlanning`

- **Date :** 2026-12-26
- **Nature Gapp cible (`generationMode`) :** `full_crud`
- **Ticket :** `T-044`

## Fichiers archivés
- `Models/SeancePlanning.php` : `JOURS_SEMAINE`, casts, `getJourSemaineLabelAttribute()`, `generateReference()`, `__toString()`.
- `Services/SeancePlanningService.php` & `Services/Traits/SeancePlanning/SeancePlanningConfirmTrait.php` : `beforeCreate/beforeUpdate/beforeDelete`, `findOrCreatePlanning()`, confirmation créneau courant.
- `Controllers/SeancePlanningController.php` & `App/Requests/SeancePlanningRequest.php` : scoping groupes formateur, `aConfirmer`, `creerEtConfirmer`, `confirmer`.
- `resources/views/seancePlanning/custom/{_table,_fields,_confirm_modal}.blade.php` & `lang/fr/seancePlanning.php`.
