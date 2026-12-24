# Structure et Navigation dans `data-ia-context`

## 1. Dossiers Racines
- **`docs/` :** Guides compacts destinés au Concepteur humain.
- **`cadres/` :** Cadres communs Gapp (mini-frameworks partagés par tous les packages : `gapp-service/`, `gapp-crud-v1/`, `gapp-crud-v3/`).
- **`resources/` :** Explications unitaires des mécanismes transverses hors-cadre Gapp (`job-manager-polling.md`, `routes-custom.md`, `services-transverses-sans-table.md`, `candidats-gapp.md`).

## 2. Dossier par Package (`Pkg<Nom>/`)
- **`IA_Context.md` (<= 120 lignes) :** Point d'entrée rapide (mission, entités/liens, cadre suivi, services réutilisables).
- **`database.md` (<= 150 lignes) :** Tables, colonnes clés et relations du package uniquement.
- **`use-cases.md` (<= 150 lignes) :** Acteurs, cas d'utilisation et règles métier stables (co-édités par conception et pratique).
- **`ui-et-parametrage.md` (optionnel, <= 120 lignes) :** Filtres, vues `custom/` et paramétrages CRUD.
- **`resources/` (optionnel) :** Fiches spécifiques à un seul package (un fichier par sujet).
