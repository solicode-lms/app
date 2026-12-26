# Manifeste d'Archive V1 : PkgApprentissage / RealisationUa

- Date d'archivage : 2026-12-26 17:32
- Entite cible : modules/PkgApprentissage/Models/RealisationUa.php
- Archive : _archive/v1/PkgApprentissage/RealisationUa/

## 1. Fichiers Custom & Modifies Archives (V1)
- Models/RealisationUa.php
- Services/RealisationUaService.php
- resources/lang/fr/realisationUa.php
- resources/views/realisationUa/custom/fields/note_cache.blade.php
- resources/views/realisationUa/custom/fields/note_cc_cache.blade.php
- resources/views/realisationUa/custom/fields/progression_cache.blade.php

## 2. Specifications Metier a Adapter en V3
- Parent intermediaire (embedded_crud) embarquant RealisationChapitre, RealisationUaPrototype et RealisationUaProjet.
- Decouper RealisationUaService (398L) en Traits < 300 lignes (Lifecycle + Progression).
- Porter note_cache, note_cc_cache et progression_cache (avec <x-ui.progression-segments>) en ActiveUI.
