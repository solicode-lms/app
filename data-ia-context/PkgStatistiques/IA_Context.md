# `PkgStatistiques` — Contexte IA

## 1. Mission & Périmètre
Package d'agrégations et de vues statistiques transversales (sans modèles Eloquent propres dans `Models/`).

## 2. Composants
- Consomme les services des packages métier (`PkgRealisationTache`, `PkgRealisationProjets`, `PkgAbsences`, `PkgFormation`, etc.) sans requêter directement leurs Models.

## 3. À Compléter via `ia-context-dev`
- Exécuter `/ia-context-dev` sur `PkgStatistiques` pour inventorier ses Services, Contrôleurs et Routes.
