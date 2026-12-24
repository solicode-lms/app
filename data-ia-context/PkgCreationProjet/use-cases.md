# Cas d'Utilisation & Règles Métier : `PkgCreationProjet`

## 1. Acteurs
- **Formateur :** Crée, paramètre et clone ses projets pédagogiques, définit livrables et ressources, mobilise les UA et constitue les équipes.
- **Admin :** Supervise l'ensemble des projets, livrables, mobilisations et équipes.

## 2. Cas d'Utilisation Principaux
- **UC-CPR-01 :** Créer un projet rattaché à une filière, un groupe et une session, avec initialisation des tâches et livrables par défaut.
- **UC-CPR-02 :** Cloner un projet complet (tâches, livrables, ressources, pivot `livrable_tache`).
- **UC-CPR-03 :** Gérer les livrables (`Livrable`, V3) et les ressources (`Resource`, V3) d'un projet.
- **UC-CPR-04 :** Mobiliser une unité d'apprentissage (`MobilisationUa`, V3) avec calcul automatique des critères et barèmes N2/N3.
- **UC-CPR-05 :** Constituer et mettre à jour des équipes (`EquipeProjet`, V3) à partir des apprenants du groupe du projet.

## 3. Règles Métier Stables
- **Projet :** Seul le formateur propriétaire (ou l'admin) peut modifier un projet ; `filiere_id`, `groupe_id` et `session_formation_id` sont verrouillés après création ; suppression bloquée (`BlException`) si des affectations existent.
- **Livrable & Resource :** `afterCreateRules()`, `afterUpdateRules()` et `destroy()` appellent `touch()` sur le `Projet` parent ; `Livrable::generateReference()` compose `{projet.reference}-{titre}`.
- **MobilisationUa (`MobilisationUaCrudTrait` / `DataCalculTrait` / `RelationsTrait`) :**
  - Unicité stricte `(projet_id, unite_apprentissage_id)` contrôlée avant création (`BlException`).
  - `dataCalcul(array $data): array` enrichit les critères HTML (`<ul><li>...</li></ul>`) et barèmes N2/N3 depuis `UniteApprentissage::critereEvaluations` (repli `4` et `2` si somme <= 0).
  - À la création : génère les tâches N1 (tutoriels si `is_auto_insert_chapitres`, sinon imitation) et N2/N3, appelle `touch()` sur `Projet` et synchronise les tâches N2/N3.
  - À la suppression (`destroy`) : supprime les tâches N1 liées via `TacheService::destroy()`, appelle `touch()` sur `Projet` et resynchronise N2/N3.
- **EquipeProjet (`EquipeProjetService`) :**
  - `beforeUpdateRules()` bloque par `BlException` le retrait d'un apprenant si ses `RealisationTache` liées aux tâches d'équipe ne sont pas à l'état `TODO` ; sinon mémorise ces réalisations `TODO` et les supprime dans `afterUpdateRules()`.
  - `afterCreateRules()` et `afterUpdateRules()` affectent automatiquement les tâches d'équipe aux membres via `affecterTachesEquipeAuxApprenants()`.
