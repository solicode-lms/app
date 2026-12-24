# `PkgSessions` — Contexte IA

## 1. Mission & Périmètre
Gestion des sessions de formation, de l'alignement des unités d'apprentissage (`AlignementUa`) et des livrables attendus par session (`LivrableSession`).

## 2. Entités & Liens Inter-Packages
- **Modèles (`modules/PkgSessions/Models/`) :** `SessionFormation`, `AlignementUa`, `LivrableSession`.
- **Liens principaux :** `SessionFormation` liée à `PkgFormation::Filiere` ; `AlignementUa` liée à `PkgCompetences::UniteApprentissage`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v1](../cadres/gapp-crud-v1/cadre-gapp-crud-v1.md).
- **Traits Widgets (`< 300` lignes) :** `AlignementUaService::AlignementUaWidgetPlanificationTrait` (`IND-108`, TCP-UA sans fallback fictif).
- **Import Web Multi-Niveaux :** `SessionFormationService::SessionFormationWebImportTrait` (`N1` Web, `N2` Structurer, `N3` Professionaliser) avec sources paramétrables (`$webImportSources`), prévisualisation différentielle et protection des `SessionFormation` liées à des `Projet`.
- **Alimentation données :** CSV DataSeeders dans `modules/PkgSessions/Database/data/` (importés via `deploy/imports/sessions/`).

## 4. À Compléter via `ia-context-dev`
- Exécuter `/ia-context-dev` sur `PkgSessions` pour détailler `database.md` et `use-cases.md`.
