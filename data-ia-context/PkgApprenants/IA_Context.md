# `PkgApprenants` — Contexte IA

## 1. Mission & Périmètre
Gestion du cycle de vie des apprenants et des promotions. Package **`100 % V3 ActiveUI`** *(zéro modèle V1 ; import Konosys rapatrié dans le CRUD `Apprenant` via `.aui-crud-subbar` et `ApprenantRoute.custom.php`)* :
1. Profils apprenants (`Apprenant`, **V3 `full_crud`**) synchronisés avec `User` *(PkgAutorisation)* et import Excel/CSV Konosys (`apprenants.importKonosys`).
2. Promotions (`Groupe`, **V3 `full_crud`**) liées à `Filiere`, `AnneeFormation` et `Formateur`.
3. Référentiels auxiliaires (`NiveauxScolaire`, `Nationalite`, **V3 `full_crud`**) et couches métier sans CRUD HTTP/UI (`ApprenantKonosy`, `SousGroupe` temporaire jusqu'à `T-008`, **`business_only` V3**).

## 2. Entités & Liens Inter-Packages
- **`Apprenant`** (`apprenants`, **V3 `full_crud`**) : Global Scope `inactif` (support V3 stateless + fallback V1), `ApprenantServiceWidgets` (`$dataSources`), création auto `User`, `initPassword`, action secondaire **« Importer depuis Konosys »** (`ApprenantController::importKonosys` ➔ `ApprenantKonosyImport` ➔ `ApprenantKonosyService`).
- **`Groupe`** (`groupes`, **V3 `full_crud`**) : Lié à `Filiere`, `AnneeFormation`, `Formateur` (`formateur_groupe`), `Apprenant` (`apprenant_groupe`) ; `GroupeService::getData()` scopé par formateur.
- **`NiveauxScolaire`** (`niveaux_scolaires`, **V3 `full_crud`**) & **`Nationalite`** (`nationalites`, **V3 `full_crud`**) : Onglets `EditHasMany` `Apprenants` actifs.
- **`ApprenantKonosy`** (`apprenant_konosies`, **`business_only` V3**) : Tampon d'import Konosys (`ApprenantKonosyService` + `ApprenantKonosyImport`).
- **`SousGroupe`** (`sous_groupes`, **`business_only` V3** temporaire) : Conservé en couche métier uniquement jusqu'à sa suppression définitive dans `T-008`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md) (`Base3Service`, `CrudController`, `ActiveUI`, `V1CompatibilityTrait` conservé temporairement).
- **Parents régénérés :** `PkgAutorisation::User`, `PkgFormation::Filiere`, `PkgFormation::AnneeFormation`.

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- Filtres, vues & sources de données : [ui-et-parametrage.md](./ui-et-parametrage.md)
