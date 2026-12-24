# Cadres Gapp vs Mécanismes Hors-Cadre

Le Concepteur et les agents distinguent deux niveaux :

- **Dans `cadres/` (Mini-frameworks Gapp communs) :**
  - `cadres/gapp-service/` : Socle `BaseService` / `Base3Service`, hooks CRUD et `BlException`.
  - `cadres/gapp-crud-v1/` : CRUD legacy (`TableUI`, `FilterUI`, `ViewState`, `custom/`).
  - `cadres/gapp-crud-v3/` : CRUD réactifs (`Base3Service`, `CrudController`, `gapp-ui`, `// Gapp v3`).
- **Dans `resources/` et `Pkg<Nom>/resources/` (Hors-cadre / Spécifique) :**
  - Chaque mécanisme hors-cadre possède son propre fichier dédié (1 explication = 1 fichier).
  - Les mécanismes transverses récurrents candidats à entrer dans Gapp sont listés dans [../resources/candidats-gapp.md](../resources/candidats-gapp.md).
