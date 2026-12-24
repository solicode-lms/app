# `PkgCompetences` — Contexte IA

## 1. Mission & Périmètre
Référentiel pédagogique structurant la hiérarchie APC : compétences, micro-compétences, unités d'apprentissage, chapitres, phases et critères d'évaluation.

## 2. Entités & Liens Inter-Packages
- **Modèles (`modules/PkgCompetences/Models/`) :** `Competence`, `MicroCompetence`, `UniteApprentissage`, `Chapitre`, `PhaseEvaluation`, `CritereEvaluation`.
- **Typologie (`App/Enums/`) :** `TypeChapitreEnum` (`tuto-tache`, `tuto-atelier`, `tuto-isole` par défaut, `tuto-sequence`) et `TypeUaEnum` (`ua-tache`, `ua-lab-non-guide`, `ua-lab-guide`, `ua-tuto` par défaut).
- **Liens principaux :** Lié à `PkgFormation::Module` et `Formateur`, `PkgSessions::AlignementUa`, `PkgApprentissage` (réalisations), `PkgQcm::Question`, `PkgTableauBord::Remediation`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v1](../cadres/gapp-crud-v1/cadre-gapp-crud-v1.md).
- **Alimentation données :** CSV DataSeeders dans `modules/PkgCompetences/Database/data/` (importés via `deploy/imports/sessions/`).

## 4. À Compléter via `ia-context-dev`
- Exécuter `/ia-context-dev` sur `PkgCompetences` pour détailler `database.md` et `use-cases.md`.
