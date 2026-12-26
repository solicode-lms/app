# Manifeste d'Archive V1 : PkgApprentissage / RealisationModule

- Date d'archivage : 2026-12-26 17:32
- Entite cible : modules/PkgApprentissage/Models/RealisationModule.php
- Archive : _archive/v1/PkgApprentissage/RealisationModule/

## 1. Fichiers Custom & Modifies Archives (V1)
- Models/RealisationModule.php
- Services/RealisationModuleService.php
- Controllers/RealisationModuleController.php
- Routes/RealisationModuleRoute.php
- App/Exports/RealisationModuleExport.php
- App/Exports/RealisationModuleCanevasExport.php
- resources/lang/fr/realisationModule.php
- resources/views/realisationModule/custom/_table.blade.php
- resources/views/realisationModule/custom/fields/module.blade.php
- resources/views/realisationModule/custom/fields/note_cache.blade.php
- resources/views/realisationModule/custom/fields/progression_cache.blade.php
- resources/views/layouts/custom/_sidebar.blade.php

## 2. Specifications Metier a Adapter en V3
- Entite full_crud embarquant RealisationCompetence en EditHasMany.
- Decouper RealisationModuleService (386L) en Traits < 300 lignes et supprimer viewState/sessionState.
- Porter RealisationModuleController (scope apprenant index/show, exportCanevas @DynamicPermissionIgnore, export csv/xlsx stateless) + RealisationModuleRoute.custom.php.
- Porter custom/_table.blade.php (ligne rose si bareme_non_evalue_cache > 0, drill-down show unique Competence/MicroCompetence) et custom/fields/* vers ActiveUI.
