# `PkgEvaluateurs` — Contexte IA

## 1. Mission & Périmètre
Gestion des évaluateurs externes et des grilles d'évaluation appliquées aux réalisations de projets et de tâches (`100 %` V3 `ActiveUI` sans `ViewState` ni `SessionState`).

## 2. Entités & Nature Gapp (`generationMode`)
- **`Evaluateur`** (`full_crud`, V3 `ActiveUI`) : gestion des évaluateurs ; création automatique d'un compte `User` (rôle `evaluateur`) si `user_id` est vide et action `initPassword` (JSON/HTML).
- **`EvaluationRealisationProjet`** (`embedded_crud`, V3 `ActiveUI`) : grille d'évaluation projet embarquée dans `RealisationProjet` et `Evaluateur` ; attributs dynamiques (`nomApprenant`, `note`, `bareme_note`) sérialisés dans `serializeItem()` + affichage `Note / Barème` et `Moyenne` dans `custom/_table.blade.php`.
- **`EvaluationRealisationTache`** (`embedded_crud`, V3 `ActiveUI`) : grille de notation tâche embarquée dans `RealisationTache` et `EvaluationRealisationProjet` ; barème dynamique (`max_note`, `step=0.25`) dans `custom/_fields.blade.php` (résolution DOM paresseuse compatible `x-teleport`), livrables réalisés/manquants dans `custom/_table.blade.php`.
- **`EtatEvaluationProjet`** (`business_only`, `Base3Service`) : référentiel des états (`A_FAIRE`, `EN_VALIDATION`, `TERMINEE`), modèle/service conservés sans CRUD UI.
- **`AffectationProjetEvaluateur`** (`none`) : table pivot pure (`affectation_projet_evaluateur`).

## 3. Règles Métier & Hooks Clés
- **`EvaluateurService::create()`** : provisionne un `User` (`Role::EVALUATEUR_ROLE`) lorsque `user_id` est nul ; `initPassword()` délègue à `UserService::initPassword()`.
- **`EvaluationRealisationProjetService::SyncEvaluationRealisationProjet($affectationProjet)`** : synchronise en transaction les évaluations projet pour tous les évaluateurs affectés ; `afterCreateRules()` crée les `EvaluationRealisationTache` pour chaque tâche sans `projet_origine_note_id`.
- **`EvaluationRealisationTacheService::afterUpdateRules()`** : recalcule la moyenne sur `RealisationTache.note` et fait transiter `EvaluationRealisationProjet` (`A_FAIRE` ➔ `EN_VALIDATION` ➔ `TERMINEE`) ; tri par défaut sur `taches.ordre`.
- **Navigation Évaluateur (`MenuRegistry::evaluateurMenu()`)** : accès centré sur `Tableau de bord`, `Réalisations Projets` (scoped à l'évaluateur dans `RealisationProjetService::applyOwnershipScope()`) et `Mon Profil`.

## 4. Cadre & Tests
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + architecture V3 (`Base3Service`, `CrudController`, `gapp-ui`, `ActiveUI`).
- **Tests Feature :** `tests/Feature/PkgEvaluateurs/Mvp/EvaluationProjetEtTacheTest.php`.
- **Archive V1 :** `_archive/v1/PkgEvaluateurs/{EtatEvaluationProjet,EvaluationRealisationTache,EvaluationRealisationProjet,Evaluateur}/`.
