# Manifeste d'Archive V1 : PkgApprentissage / RealisationUaPrototype

- Date d'archivage : 2026-12-26 17:32
- Entite cible : modules/PkgApprentissage/Models/RealisationUaPrototype.php
- Archive : _archive/v1/PkgApprentissage/RealisationUaPrototype/

## 1. Fichiers Custom & Modifies Archives (V1)
- Models/RealisationUaPrototype.php
- Services/RealisationUaPrototypeService.php
- App/Requests/RealisationUaPrototypeRequest.php
- resources/lang/fr/realisationUaPrototype.php
- resources/views/realisationUaPrototype/custom/fields/criteres_evaluation.blade.php
- resources/views/realisationUaPrototype/custom/fields/note.blade.php
- resources/views/realisationUaPrototype/custom/fields/realisationTache.blade.php
- resources/views/realisationUaPrototype/custom/forms/note.blade.php

## 2. Specifications Metier a Adapter en V3
- Sous-CRUD embarque (embedded_crud) sous RealisationUa et RealisationTache.
- Remplacer viewState/sessionState dans RealisationUaPrototypeService::initFieldsFilterable() par cascade stateless + ActiveRoleService.
- Conserver RealisationUaPrototypeRequest (lte:bareme), updatedObserverJob et recopie note Prototype -> Projet.
- Porter custom/fields/* (score QCM inclus) et custom/forms/note.blade.php vers ActiveUI.
