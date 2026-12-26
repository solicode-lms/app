# Manifeste Archive V1 — `PkgAbsences::SeanceFormation`

- **Date :** 2026-12-26
- **Nature Gapp cible (`generationMode`) :** `full_crud`
- **Ticket :** `T-044`

## Fichiers archivés
- `Models/SeanceFormation.php` : casts, `getFormateurAttribute`, `getGroupeAttribute`, `getCodeSeanceAttribute`, `generateReference()`, `__toString()`.
- `Services/SeanceFormationService.php` & `Services/Traits/SeanceFormation/*` : `dataCalcul()`, hooks `beforeCreate/afterCreate/beforeUpdate/afterUpdate`, séances auto, actions de lot, filtres `DateRange`/état/origine.
- `Controllers/SeanceFormationController.php` & `App/Requests/{,Base/}SeanceFormationRequest.php` : validation `seance_planning_id`, `validerConfirmes`, `marquerTousPresents`, `marquerTousAbsents`, `forcerConfirmation`, `cloturer`, `reouvrir`, `show` feuille d'appel.
- `resources/views/seanceFormation/custom/{_index,_table,_fields,_show}.blade.php` & `lang/fr/seanceFormation.php`.
