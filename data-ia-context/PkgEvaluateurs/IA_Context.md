# `PkgEvaluateurs` — Contexte IA

## 1. Mission & Périmètre
Gestion des évaluateurs et des grilles/états d'évaluation appliqués aux réalisations de projets et de tâches.

## 2. Entités & Liens Inter-Packages
- **Modèles (`modules/PkgEvaluateurs/Models/`) :** `Evaluateur`, `EtatEvaluationProjet`, `EvaluationRealisationProjet`, `EvaluationRealisationTache`.
- **Liens principaux :** `Evaluateur` lié à `PkgFormation::Formateur` ; évaluations liées à `PkgRealisationProjets` et `PkgRealisationTache`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v1](../cadres/gapp-crud-v1/cadre-gapp-crud-v1.md).

## 4. À Compléter via `ia-context-dev`
- Exécuter `/ia-context-dev` sur `PkgEvaluateurs` pour détailler `database.md` et `use-cases.md`.
