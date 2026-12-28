# `PkgRealisationTache` — Contexte IA

## 1. Mission & Périmètre
Exécution opérationnelle, suivi d'avancement, détection d'inactivité et validation des tâches par les apprenants :
1. Transitions d'états (`RealisationTache`, `EtatRealisationTache`, `WorkflowTache`, incluant `EN_EVALUATION` et demande volontaire `BESOIN_AIDE`).
2. Traçabilité (`HistoriqueRealisationTache`, `CommentaireRealisationTache`, `RevisionTache`, `LiveCoding`, `suivi_accompagnements`).
3. Suivi temporel (`SeanceService`), pilotage widgets (`W-03`..`W-06`) et détection d'inactivité.

## 2. Entités & Liens Inter-Packages
- **`RealisationTache`** (`realisation_taches`) : Liée à `Tache` *(PkgCreationTache)*, `RealisationProjet` *(PkgRealisationProjets)*, `EtatRealisationTache`, `HistoriqueRealisationTache`, `CommentaireRealisationTache`, `RevisionTache`, `LiveCoding`.
- **`WorkflowTache` & `EtatRealisationTache` :** Incluent `EN_EVALUATION` (file `W-04`), `TO_APPROVE`, `VALIDE_INTERMEDIAIRE`, et `BESOIN_AIDE` (*« Besoin d'aide »*, ex-`EN_REMEDIATION`, `is_editable_only_by_formateur = false`).
- **`TacheAffectation`** (`tache_affectations`) : Porte `date_fin_live_coding_collectif` pour isoler la bascule post-Live Coding par tâche (`IN_PROGRESS`/`PAUSED`/`REVISION_NECESSAIRE` uniquement, hors `TODO`). Aucun fallback sur `affectation_projets.date_fin_live_coding_collectif`. Migration corrective idempotente `2026_12_25_091500_reset_false_auto_post_lc_besoin_aide_to_todo.php` (remet en `TODO` les faux `BESOIN_AIDE` auto sans Live Coding sur la tâche et sans `[Demande Apprenant]`).

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md) *(entités 100 % V3 : `RealisationTache`, `TacheAffectation`, `EtatRealisationTache`, `HistoriqueRealisationTache`, `LiveCoding`, `RevisionTache`, `WorkflowTache`)*.
- **Services & Traits réutilisables :**
  - `RealisationTacheService` (`CrudTrait` — recalcul auto progression + `lancerLiveCodingSiEligible()` post-update, `CreationHookTrait`, `AbsenceTrait` — reprise libre `ABSENT -> IN_PROGRESS`, `RemediationTrait` — suivi persistant `suivi_accompagnements` ouvert sur `BESOIN_AIDE` avec `diagnostic` explicite conservé au retour `IN_PROGRESS`/`PAUSED`, `ChapitreUaTrait`, `GetterTrait`, `FilterTrait`, `ActionsTrait`, `NoteTrait`, `JobTrait`, `MassCrudTrait`, `WidgetPilotageTrait` — `reprendreDepuisBesoinAide`, `WidgetAccompagnementTrait` — `marquerAccompagnementTraite`, `reouvrirAccompagne`, `mettreEnCoursDepuisWidget`, `getSuivisAccompagnementsTraites`, `WidgetDebutSeanceTrait`, `WidgetDebutSeanceGroupTrait`, `WidgetQueryTrait`, `WidgetRevisionTrait`, `WidgetFileAttenteTrait`, `WidgetFormateurTrait` — `autoriserTacheEnParallele`). `serializeItem()` expose `can_manage_livrables` (Apprenant propriétaire uniquement via `ActiveRoleService`), pilotant le raccourci Gapp V3 natif `realisationTache.livrablesRealisations` (`PkgRealisationProjets::livrablesRealisation._fields`) dans `realisationTache/custom/_index.blade.php`, `_table.blade.php` et `_kanban.blade.php` (bouton masqué sur `_table_evaluation.blade.php` et pour Formateur/Évaluateur/Admin).
  - `TacheAffectationService` : progression (`pourcentage_realisation_cache` hors `PAUSED`/`NOT_VALIDATED`/`ABSENT`), déclenchement automatique Live Coding (cascade `TacheAffectation > Tache > AffectationProjet > 50`), `updateSeuilLiveCodingDepuisWidget()` (`TacheAffectationEncadrementWidgetTrait`) et requête `getLiveCodingTutorielActif()` (verrouillage sur tâche en attente/cours LC sans passer au tuto suivant, présentateur en tête + cohorte active non validée).
  - **Routes custom (`RealisationTacheRoute.custom.php` & `TacheAffectationRoute.custom.php`) :** `demanderAideRemediation`, `reprendreDepuisBesoinAide`, `marquerAccompagne`, `reouvrirAccompagne`, `mettreEnCoursDepuisWidget`, `autoriserParallele`, `reprendreDepuisAbsent`, `passerEnEvaluation`, `validerLiveCodingTutoriel`, `mettreEnPauseDepuisWidget`, `validerPairsPostLiveCoding`, `passerPairsEnValideIntermediaire`, `tacheAffectations.updateSeuilLiveCoding`.
  - **Services autonomes sans table BDD :** `SeanceService`, `SituationPedagogiqueService`, `InactivitePedagogiqueService` ➔ [services-transverses-sans-table.md](../resources/services-transverses-sans-table.md).
- **Hors-cadre propre au package :** Macro-situations et détection d'inactivité ➔ [resources/situations-et-inactivite.md](./resources/situations-et-inactivite.md).

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- Filtres, pills & pièges `ViewState` : [ui-et-parametrage.md](./ui-et-parametrage.md)
