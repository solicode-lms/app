# Manifeste d'Archive V1 : PkgApprentissage / RealisationChapitre

- Date d'archivage : 2026-12-26 17:32
- Entite cible : modules/PkgApprentissage/Models/RealisationChapitre.php
- Archive : _archive/v1/PkgApprentissage/RealisationChapitre/

## 1. Fichiers Custom & Modifies Archives (V1)
- Models/RealisationChapitre.php
- Services/RealisationChapitreService.php
- resources/lang/fr/realisationChapitre.php
- resources/views/realisationChapitre/custom/fields/chapitre.blade.php
- resources/views/realisationChapitre/custom/fields/realisationUa.blade.php

## 2. Specifications Metier a Adapter en V3
- Sous-CRUD embarque (embedded_crud) sous RealisationUa et RealisationTache.
- Conserver RealisationChapitre (relations $with, saving date_debut/date_fin) et RealisationChapitreService (256L, Observer Job + mapping etats Tache <-> Chapitre).
- Migrer les vues custom/fields/chapitre.blade.php et visualisation realisationUa.blade.php vers ActiveUI.
