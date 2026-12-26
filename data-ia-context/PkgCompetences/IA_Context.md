# `PkgCompetences` — Contexte IA

## 1. Mission & Périmètre
Référentiel pédagogique structurant la hiérarchie APC : compétences (`Competence`), micro-compétences (`MicroCompetence`), unités d'apprentissage (`UniteApprentissage`), tutoriels/chapitres (`Chapitre`), critères d'évaluation (`CritereEvaluation`) et phases d'évaluation (`PhaseEvaluation`). Package **`100 % V3 ActiveUI`** *(zéro reliquat V1 ; action obsolète `startFormation` supprimée ; `12` fichiers orphelins `Technology`/`Niveau*` purgés)*.

## 2. Entités & Liens Inter-Packages
- **`Competence`** (`competences`, **V3 `full_crud`**) : Liée à `PkgFormation::Module` (onglet `EditHasMany` actif sur `Module`) et `MicroCompetence`.
- **`MicroCompetence`** (`micro_competences`, **V3 `full_crud`**) : Domaine de compétence lié à `Competence` et `UniteApprentissage`.
- **`UniteApprentissage`** (`unite_apprentissages`, **V3 `full_crud`**) : Liée à `MicroCompetence`, `Chapitre`, `CritereEvaluation` (`EditHasMany`), `PkgSessions::AlignementUa` et `PkgCreationProjet::MobilisationUa`.
- **`Chapitre`** (`chapitres`, **V3 `full_crud`**) : Tutoriels ordonnés par `unite_apprentissage_id` (`scopeOrderedByEtapeEtOrdre`, génération auto du `code`, `getOrCreateImitationChapitre`).
- **`CritereEvaluation`** (`critere_evaluations`, **V3 `embedded_crud`**) : Critères ordonnés par `unite_apprentissage_id`, utilisés en onglet `EditHasMany` (exclus du menu global).
- **`PhaseEvaluation`** (`phase_evaluations`, **`business_only` V3**) : Table de référence statique sans CRUD HTTP/UI.
- **Typologie (`App/Enums/`) :** `TypeChapitreEnum` (`tuto-tache`, `tuto-atelier`, `tuto-isole` par défaut, `tuto-sequence`) et `TypeUaEnum` (`ua-tache`, `ua-lab-non-guide`, `ua-lab-guide`, `ua-tuto` par défaut), validés dans `ChapitreRequest` et `UniteApprentissageRequest`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md) (`Base3Service`, `CrudController`, `ActiveUI`, `V1CompatibilityTrait` conservé temporairement pendant la transition `PkgApprentissage` / `PkgQcm`).
- **Services métier :**
  - `ChapitreService` : ordonnancement groupé par `unite_apprentissage_id`, auto-génération `code` (`{uaCode}-{ordre}`), `getOrCreateImitationChapitre()`.
  - `UniteApprentissageService` : `defaultSort()` par `code`, source `uaNonAlignee` (`uniteApprentissageNonAligneeQuery`, `getUaNonAlignee`).
  - `CompetenceService` : eager loading `$index_with_relations` (`module.filiere`, groupes/formateurs/apprenants).
  - `CritereEvaluationService` : ordonnancement groupé par `unite_apprentissage_id`.
- **Alimentation données :** CSV DataSeeders dans `modules/PkgCompetences/Database/data/`.
