# Contexte IA : `PkgCreationProjet`

## 1. Mission & Périmètre
Cœur de l'ingénierie pédagogique des projets : création et clonage des projets (`Projet`, **V3**), natures de livrables (`NatureLivrable`, **`business_only` V3**), livrables attendus (`Livrable`, **V3**), ressources (`Resource`, **V3**), mobilisation d'unités d'apprentissage (`MobilisationUa`, **V3**) et équipes (`EquipeProjet`, **V3**). Package **`100 % V3`**.

## 2. Entités & Liens Inter-Packages
- **`Projet`** (`projets`, **V3**) : Projet conçu par un formateur (`PkgFormation::Filiere`, `Formateur`, `PkgApprenants::Groupe`, `PkgSessions::SessionFormation`, `PkgCreationTache::Tache` V3, `PkgRealisationProjets::AffectationProjet` V3) ; filtré sur l'année de formation active via la métadonnée Gapp `systemContextScope` portée par `BaseProjet` (`relationPath: 'groupe'`).
- **`Livrable`** (`livrables`, **V3**) & **`NatureLivrable`** (`nature_livrables`, **`business_only` V3**, sans CRUD HTTP/UI) : Dépôts attendus (`Tache` via `livrable_tache`, `PkgRealisationProjets::LivrablesRealisation`).
- **`Resource`** (`resources`, V3) : Supports didactiques rattachés à un `Projet`.
- **`MobilisationUa`** (`mobilisation_uas`, V3) : Alignement d'une `PkgCompetences::UniteApprentissage` sur un `Projet` et génération des tâches N1/N2/N3 (`Tache`).
- **`EquipeProjet`** (`equipe_projets`, V3) : Équipes d'apprenants (`PkgApprenants::Apprenant` via `apprenant_equipe_projet`, `Core::SysColor`, `Tache`).

## 3. Cadres & Mécanismes Réutilisables
- **Cadres :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) et [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md) (`100 % V3 ActiveUI` : `Projet`, `Resource`, `Livrable`, `MobilisationUa`, `EquipeProjet` en `full_crud` ; `NatureLivrable` en `business_only`).
- **Services réutilisables :**
  - `ProjetService` (`ProjetCrudTrait`, `ProjetActionsTrait`, `ProjetCalculTrait`, `ProjetRelationsTrait`) : clonage stateless complet d'un projet (`clonerProjet`), initialisation des tâches par phase et mobilisations UA, livrables par défaut, `dataCalcul(array $data): array` depuis `session_formation_id`, `serializeItem()` enrichi pour la carte projet, et verrouillage de `filiere_id`/`groupe_id`/`session_formation_id` en édition (`BlException`).
  - `LivrableService` & `ResourceService` (`Base3Service`) : mise à jour du timestamp du `Projet` parent (`touch()`) à la création, modification et suppression.
  - `MobilisationUaService` (`MobilisationUaCrudTrait`, `MobilisationUaDataCalculTrait`, `MobilisationUaRelationsTrait`) : unicité UA/Projet (`BlException`), calcul dynamique des critères et barèmes N2/N3 (`dataCalcul`), création/suppression des tâches N1 et synchronisation N2/N3 (onglet `EditHasMany` `Tache` réactivé).
  - `EquipeProjetService` (`Base3Service`) : blocage `BlException` si retrait d'un apprenant avec tâches hors `TODO`, affectation automatique des tâches d'équipe (onglet `EditHasMany` `Tache` réactivé).
- **Routes custom V3 (`@DynamicPermissionIgnore`) :** `mobilisationUas.uniteApprentissagesByProjet` et `equipeProjets.apprenantsByProjet`.

## 4. Sous-Fichiers du Package
- **Structure BDD :** [database.md](./database.md)
- **Cas d'utilisation :** [use-cases.md](./use-cases.md)
- **UI & Paramétrage :** [ui-et-parametrage.md](./ui-et-parametrage.md)
