# `PkgApprenants` — Contexte IA

## 1. Mission & Périmètre
Gestion du cycle de vie des apprenants et des promotions :
1. Profils apprenants (`Apprenant`) synchronisés avec `User` *(PkgAutorisation)*.
2. Promotions (`Groupe`) et regroupements (`SousGroupe`).
3. Référentiels auxiliaires (`NiveauxScolaire`, `Nationalite`) et sources de données pour widgets.

## 2. Entités & Liens Inter-Packages
- **`Apprenant`** (`apprenants`) : Lié à `User` *(PkgAutorisation)*, `Groupe`, `NiveauxScolaire`, `Nationalite`, `RealisationTache` *(PkgRealisationTache)*, `AffectationProjet` *(PkgRealisationProjets)*, `RealisationCompetence` *(PkgCompetences)*.
- **`Groupe`** (`groupes`) : Lié à `Filiere` et `AnneeFormation` *(PkgFormation)*, `Formateur` *(PkgFormation)*, `Apprenant`, `SousGroupe`.
- **`SousGroupe`** (`sous_groupes`) : Sous-ensemble de `Groupe` lié aux apprenants.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v1](../cadres/gapp-crud-v1/cadre-gapp-crud-v1.md).
- **Services réutilisables :** `ApprenantService` (Global Scope `inactif` filtrant `actif = true`, `find()` via `withoutGlobalScope('inactif')`, trait `ApprenantServiceWidgets` exposant `$dataSources`), `GroupeService`.

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- Filtres, vues & sources de données : [ui-et-parametrage.md](./ui-et-parametrage.md)
