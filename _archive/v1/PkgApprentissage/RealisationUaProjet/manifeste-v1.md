# Manifeste d'Archive V1 : PkgApprentissage / RealisationUaProjet

- Date d'archivage : 2026-12-26 17:32
- Entite cible : modules/PkgApprentissage/Models/RealisationUaProjet.php
- Archive : _archive/v1/PkgApprentissage/RealisationUaProjet/

## 1. Fichiers Custom & Modifies Archives (V1)
- Models/RealisationUaProjet.php
- Services/RealisationUaProjetService.php
- App/Requests/RealisationUaProjetRequest.php
- resources/lang/fr/realisationUaProjet.php
- resources/views/realisationUaProjet/custom/fields/criteres_evaluation.blade.php
- resources/views/realisationUaProjet/custom/fields/note.blade.php
- resources/views/realisationUaProjet/custom/fields/realisationTache.blade.php
- resources/views/realisationUaProjet/custom/forms/note.blade.php

## 2. Specifications Metier a Adapter en V3
- Sous-CRUD embarque (embedded_crud) sous RealisationUa et RealisationTache.
- Remplacer viewState/sessionState dans RealisationUaProjetService::initFieldsFilterable() par cascade stateless + ActiveRoleService.
- Conserver RealisationUaProjetRequest (StepRule(0.5) + lte:bareme) et Observer Job.
- Porter custom/fields/* et custom/forms/note.blade.php vers ActiveUI sans Bootstrap ni data-toggle.
