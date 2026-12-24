# Base de Données : `PkgAbsences`

## 1. `emploi_temps` (`EmploiTemp extends BaseEmploiTemp`)
- **Colonnes clés :** `titre`, `date_debut`, `date_fin` (défaut `31/07`), `formateur_id`, `annee_formation_id`, `remarque`, `est_actif`, `gestion_automatique_absence` (nullable), `reference`.
- **Relations :** `formateur` (`PkgFormation`), `anneeFormation` (`PkgFormation`), `seancePlannings` (`hasMany`).
- **Format `reference` :** `ET-F{formateur_id}-{Ymd}-{Ymd}-{RAND4}`.

## 2. `seance_plannings` (`SeancePlanning extends BaseSeancePlanning`)
- **Colonnes clés :** `emploi_temps_id`, `groupe_id`, `jour_semaine` (`1..7`), `code_seance` (`S1`/`S2`/`S3`), `est_confirmee`, `remarque`, `reference`.
- **Contrainte d'unicité :** `['emploi_temps_id', 'jour_semaine', 'code_seance', 'groupe_id']`.
- **Relations :** `emploiTemps`, `groupe` (`PkgApprenants`), `seanceFormations` (`hasMany`).
- **Format `reference` :** `SP-ET{emploi_temps_id}-G{groupe_id}-J{jour_semaine}-{code_seance}`.

## 3. `seance_formations` (`SeanceFormation extends BaseSeanceFormation`)
- **Colonnes clés :** `seance_planning_id` (`onDelete('restrict')`), `date_seance`, `remarque`, `est_cloturee`, `forcer_confirmation_apprenant`, `est_creee_automatiquement`, `reference`.
- **Contrainte d'unicité :** `['seance_planning_id', 'date_seance']`.
- **3NF :** Ne répète ni `formateur_id`, ni `groupe_id`, ni `code_seance` (accesseurs délégués à `seancePlanning`).
- **Format `reference` :** `SF-SP{seance_planning_id}-{Ymd}`.

## 4. `presences` (`Presence extends BasePresence`)
- **Colonnes clés :** `seance_formation_id`, `apprenant_id`, `confirme_apprenant_at`, `est_present` (`null`/`true`/`false`), `remarque`, `reference`.
- **Contrainte d'unicité :** `['seance_formation_id', 'apprenant_id']`.
- **Relations :** `seanceFormation`, `apprenant` (`PkgApprenants`), `presenceTacheAbsences` (`hasMany`).
- **Format `reference` :** `PR-SF{seance_formation_id}-A{apprenant_id}`.
