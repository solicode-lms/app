# Base de Données : `PkgCreationProjet`

## 1. `projets` (`Projet extends BaseProjet`, V1)
- **Colonnes clés :** `filiere_id`, `ordre`, `groupe_id`, `session_formation_id`, `titre`, `travail_a_faire`, `critere_de_travail`, `formateur_id`, `description`, `reference`, `is_auto_insert_chapitres`, `is_auto_calcule_note_realisation`, `is_session_formation`.
- **Relations :** `filiere` (`PkgFormation`), `groupe` (`PkgApprenants`), `sessionFormation` (`PkgSessions`), `formateur` (`PkgFormation`), `affectationProjets` (`PkgRealisationProjets`), `mobilisationUas`, `equipeProjets`, `taches` (`PkgCreationTache`), `livrables`, `resources`.

## 2. `nature_livrables` (`NatureLivrable`, V1) & `livrables` (`Livrable`, V3)
- **`nature_livrables` :** `nom`, `description`, `reference`.
- **`livrables` :** `nature_livrable_id`, `titre`, `projet_id`, `description`, `is_affichable_seulement_par_formateur`, `reference`.
- **Relations `Livrable` :** `belongsTo` `NatureLivrable` (eager-loadé via `$with = ['natureLivrable']`) et `Projet`, `belongsToMany` `Tache` (`livrable_tache`), `hasMany` `LivrablesRealisation` (`PkgRealisationProjets`).
- **Référence `Livrable` :** `generateReference()` retourne `{$this->projet->reference}-{$this->titre}`.

## 3. `resources` (`Resource`, V3)
- **Colonnes clés :** `nom`, `lien`, `description`, `projet_id`, `reference`.
- **Relations :** `belongsTo` `Projet`.

## 4. `mobilisation_uas` (`MobilisationUa`, V3)
- **Colonnes clés :** `unite_apprentissage_id`, `bareme_evaluation_prototype`, `bareme_evaluation_projet`, `criteres_evaluation_prototype`, `criteres_evaluation_projet`, `description`, `projet_id`, `reference`.
- **Relations :** `belongsTo` `UniteApprentissage` (`PkgCompetences`) et `Projet`, `hasMany` `Tache` (`mobilisation_ua_id`).
- **Représentation :** `__toString()` délègue à `$this->uniteApprentissage`.

## 5. `equipe_projets` (`EquipeProjet`, V3)
- **Colonnes clés :** `nom`, `description`, `sys_color_id`, `projet_id`, `reference`.
- **Relations :** `belongsTo` `SysColor` (eager-loadé via `$with = ['sysColor']`) et `Projet`, `belongsToMany` `Apprenant` (`apprenant_equipe_projet`), `hasMany` `Tache` (`equipe_projet_id`).
