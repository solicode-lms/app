# Contexte IA : `PkgCreationTache`

## 1. Mission & Périmètre
Modélisation et planification des tâches pédagogiques (`Tache`, **V3**) d'un projet, structurées par phase (`PhaseProjet`, **V3**) et seuils de Live Coding. Package **`100 % V3`** (`PrioriteTache` supprimé).

## 2. Entités & Liens Inter-Packages
- **`Tache`** (`taches`, **V3**) : Activité liée à un projet (`is_live_coding_task`, `seuil_live_coding`, `ordre` ; ➔ `PkgCreationProjet::Projet`, `Livrable`, `MobilisationUa`, `EquipeProjet`, `PkgRealisationTache::RealisationTache`).
- **`PhaseProjet`** (`phase_projets`, **V3 `full_crud`**) : Étapes du projet (dont phase prototype `N2`).

## 3. Cadre Suivi & Mécanismes Réutilisables
- **Cadres :** [gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-v3](../cadres/gapp-v3/cadre-gapp-v3.md) (`100 % V3 ActiveUI` : `Tache` et `PhaseProjet` en `full_crud` stateless `Base3Service` / `CrudController`).
- **Services & Traits réutilisables :**
  - `TacheService` (`TacheCrudTrait`, `TacheGetterTrait`, `TacheRelationsTrait`, `TacheActionsTrait`) : génération automatique de tâches depuis les UA, synchronisation des livrables/compétences, propagation `seuil_live_coding` / `is_live_coding_task` + déclenchement `lancerLiveCodingSiEligible()` dans `afterUpdateRules()`, ordonnancement groupé (`$ordreGroupColumn = 'projet_id'`), `serializeItem()` enrichi pour la carte métier.

## 4. Sous-Fichiers du Package
- **Structure BDD :** [database.md](./database.md)
- **Cas d'utilisation :** [use-cases.md](./use-cases.md)
- **UI & Paramétrage :** [ui-et-parametrage.md](./ui-et-parametrage.md)
