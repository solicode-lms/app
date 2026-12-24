# Base de Données : `PkgFormation`

## 1. `formateurs` (`Formateur extends BaseFormateur`)
- **Colonnes clés :** `matricule`, `nom`, `prenom`, `email`, `tele_num`, `adresse`, `diplome`, `echelle`, `echelon`, `user_id`, `reference`.
- **Relations :** `user` (`belongsTo`), `specialites` (`belongsToMany`, pivot `formateur_specialite`), `groupes` (`belongsToMany`, pivot `formateur_groupe`).

## 2. `filieres` (`Filiere extends BaseFiliere`)
- **Colonnes clés :** `code`, `nom`, `description`, `reference`.
- **Relations :** `modules` (`hasMany`), `groupes` (`hasMany`), `projets` (`hasMany`), `sessions` (`hasMany`).

## 3. `modules` (`Module extends BaseModule`)
- **Colonnes clés :** `code`, `nom`, `description`, `masse_horaire`, `filiere_id`, `isHaveUa`, `reference`.
- **Relations :** `filiere` (`belongsTo`), `competences` (`hasMany`), `realisationModules` (`hasMany`), `bordereauxOfficiels` (`hasMany`).

## 4. `annee_formations` (`AnneeFormation extends BaseAnneeFormation`)
- **Colonnes clés :** `titre`, `date_debut`, `date_fin`, `reference` (ex. `2025-2026`).

## 5. `specialites` (`Specialite extends BaseSpecialite`)
- **Colonnes clés :** `nom`, `description`, `reference`.
- **Relations :** `formateurs` (`belongsToMany`, pivot `formateur_specialite`).
