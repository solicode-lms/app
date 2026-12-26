# Manifeste d'Archive V1 : PkgApprentissage / RealisationCompetence

- Date d'archivage : 2026-12-26 17:32
- Entite cible : modules/PkgApprentissage/Models/RealisationCompetence.php
- Archive : _archive/v1/PkgApprentissage/RealisationCompetence/

## 1. Fichiers Custom & Modifies Archives (V1)
- Models/RealisationCompetence.php
- Services/RealisationCompetenceService.php
- resources/lang/fr/realisationCompetence.php
- resources/views/realisationCompetence/custom/fields/competence.blade.php
- resources/views/realisationCompetence/custom/fields/note_cache.blade.php
- resources/views/realisationCompetence/custom/fields/progression_cache.blade.php

## 2. Specifications Metier a Adapter en V3
- Entite full_crud embarquant RealisationMicroCompetence en EditHasMany.
- Porter competence, note_cache et progression_cache vers ActiveUI.
