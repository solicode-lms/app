# `PkgSessions` — Contexte IA

## 1. Mission & Périmètre
Gestion des sessions de formation, de l'alignement des unités d'apprentissage (`AlignementUa`), des livrables attendus (`LivrableSession`) et du **workflow dynamique de validation des sessions** (`WorkflowValidationSession`, `SessionValidation`, `ChapitreValidation`).

## 2. Entités & Liens Inter-Packages
- **Modèles (`modules/PkgSessions/Models/`) — `100 % V3 ActiveUI` :**
  - `SessionFormation` (`full_crud`, directives natives `entity.discussions` + `attribute.discussable` sur `objectifs_pedagogique`, `titre_prototype`, `titre_projet`).
  - `AlignementUa` (`full_crud`) et `LivrableSession` (`full_crud`, onglet `EditHasMany` dans `SessionFormation`).
  - `WorkflowValidationSession` (`workflow_validation_sessions`, `full_crud`) : étapes dynamiques en SQL (`V1` globale obligatoire affectation, `V2` lecture tuto par tuto, `V3` réalisation manuelle multi-formateurs, + propositions soumises par les formateurs en statut `proposee` / `is_active = false`).
  - `SessionValidation` (`session_validations`, `full_crud`) : exécutions globales (`cible = session`, `UNIQUE(session_formation_id, workflow_validation_session_id, user_id)`).
  - `ChapitreValidation` (`chapitre_validations`, `full_crud`) : exécutions tuto par tuto multi-formateurs (`cible = chapitre`, `UNIQUE(chapitre_id, workflow_validation_session_id, user_id)`).
- **Liens principaux :** `SessionFormation` ➔ `PkgFormation::Filiere`, `AnneeFormation` ; `AlignementUa` ➔ `PkgCompetences::UniteApprentissage` ; `ChapitreValidation` ➔ `PkgCompetences::Chapitre`, `PkgFormation::Formateur`, `PkgAutorisation::User`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md) (`100 % V3 ActiveUI`).
- **Workflow dynamique & Suivi Groupes :**
  - `WorkflowValidationSessionService` : gestion des étapes actives, `proposeStep()` (Formateur), `activateStep()` (Admin-Formateur), protection de `V1` et des étapes historisées.
  - `SessionValidationService` & `ChapitreValidationService` : séparation stricte `cible = session` vs `cible = chapitre` (tuto par tuto multi-formateurs).
  - `GroupeSessionSuiviService` + `SessionTutorielsValidationTrait` : résout `Projet en cours` **strictement** depuis `AffectationProjet` lié à une `SessionFormation` (`session_formation_id IS NOT NULL`), calcule `Session suivante`, le seuil personnel formateur (`UserPackageParametreService` clé `PkgSessions.etape_validation_requise`, plancher `V1`), les compteurs `Validations restantes` et la garde `assertSessionCanBeAssigned()` appelée dans `ProjetCrudTrait` et `AffectationProjetCrudTrait`.
  - Écran ActiveUI dédié : `SessionFormationController@tutorielsValidation` (`sessionFormation/custom/tutoriels-validation.blade.php`) + slot `custom/slots/row_actions.blade.php`.
- **Traits Widgets (`< 300` lignes) :** `AlignementUaService::AlignementUaWidgetPlanificationTrait` (`IND-108`, TCP-UA sans fallback fictif).
- **Import Web Multi-Niveaux :** `SessionFormationService::SessionFormationWebImportTrait` (`N1` Web, `N2` Structurer, `N3` Professionaliser) avec sources paramétrables (`$webImportSources`), prévisualisation différentielle et protection des `SessionFormation` liées à des `Projet`.
- **Alimentation données :** CSV DataSeeders dans `modules/PkgSessions/Database/data/` (importés via `deploy/imports/sessions/`).

## 4. À Compléter via `ia-context-dev`
- Exécuter `/ia-context-dev` sur `PkgSessions` pour détailler `database.md` et `use-cases.md`.
