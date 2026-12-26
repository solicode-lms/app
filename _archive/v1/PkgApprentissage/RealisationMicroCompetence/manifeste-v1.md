# Manifeste d'Archive V1 : PkgApprentissage / RealisationMicroCompetence

- Date d'archivage : 2026-12-26 17:32
- Entite cible : modules/PkgApprentissage/Models/RealisationMicroCompetence.php
- Archive : _archive/v1/PkgApprentissage/RealisationMicroCompetence/

## 1. Fichiers Custom & Modifies Archives (V1)
- Models/RealisationMicroCompetence.php
- Services/RealisationMicroCompetenceService.php
- Services/Traits/RealisationMicroCompetence/RealisationMicroCompetenceWidgetCouvertureTrait.php
- resources/lang/fr/realisationMicroCompetence.php
- resources/views/realisationMicroCompetence/custom/fields/microCompetence.blade.php
- resources/views/realisationMicroCompetence/custom/fields/note_cache.blade.php
- resources/views/realisationMicroCompetence/custom/fields/progression_cache.blade.php

## 2. Specifications Metier a Adapter en V3
- Entite full_crud embarquant RealisationUa en EditHasMany.
- Conserver RealisationMicroCompetenceWidgetCouvertureTrait (IND-107).
- Porter microCompetence, note_cache et progression_cache vers ActiveUI.
