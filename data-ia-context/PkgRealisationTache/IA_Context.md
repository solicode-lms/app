# `PkgRealisationTache` — Contexte IA

## 1. Mission & Périmètre
Exécution opérationnelle, suivi d'avancement, détection d'inactivité et validation des tâches par les apprenants :
1. Transitions d'états (`RealisationTache`, `EtatRealisationTache`, `WorkflowTache`, incluant `EN_EVALUATION` et demande volontaire `EN_REMEDIATION`).
2. Traçabilité (`HistoriqueRealisationTache`, `CommentaireRealisationTache`, `RevisionTache`, `LiveCoding`).
3. Suivi temporel (`SeanceService`), pilotage widgets Itération 1 (`W-03`..`W-06`) et détection d'inactivité.

## 2. Entités & Liens Inter-Packages
- **`RealisationTache`** (`realisation_taches`) : Liée à `Tache` *(PkgCreationTache)*, `RealisationProjet` *(PkgRealisationProjets)*, `EtatRealisationTache`, `HistoriqueRealisationTache`, `CommentaireRealisationTache`, `RevisionTache`, `LiveCoding`.
- **`WorkflowTache` & `EtatRealisationTache` :** Incluent désormais `EN_EVALUATION` (file d'évaluation `W-04`) en plus de `TO_APPROVE` et `VALIDE_INTERMEDIAIRE`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v1](../cadres/gapp-crud-v1/cadre-gapp-crud-v1.md).
- **Services & Traits réutilisables :**
  - `RealisationTacheService` (`CrudTrait`, `CreationHookTrait`, `AbsenceTrait`, `RemediationTrait`, `ChapitreUaTrait`, `GetterTrait`, `FilterTrait`, `ActionsTrait`, `NoteTrait`, `JobTrait`, `MassCrudTrait`, `WidgetPilotageTrait`, `WidgetDebutSeanceTrait`, `WidgetDebutSeanceGroupTrait`, `WidgetQueryTrait`, `WidgetRevisionTrait`, `WidgetFileAttenteTrait`, `WidgetFormateurTrait`).
  - `TacheAffectationService` : progression (`pourcentage_realisation_cache` hors `PAUSED`/`NOT_VALIDATED`/`ABSENT`), déclenchement Live Coding (cascade `TacheAffectation > Tache > AffectationProjet > 50`), `updateSeuilLiveCodingDepuisWidget()` (`TacheAffectationEncadrementWidgetTrait`) et requête `getLiveCodingTutorielActif()` (incluant tâches `0%` non clôturées + liste `apprenants_en_cours` triée par début).
  - **Routes custom (`RealisationTacheRoute.custom.php` & `TacheAffectationRoute.custom.php`) :** `demanderAideRemediation`, `reprendreDepuisAbsent`, `passerEnEvaluation`, `validerLiveCodingTutoriel`, `mettreEnPauseDepuisWidget`, `validerPairsPostLiveCoding`, `passerPairsEnValideIntermediaire`, `tacheAffectations.updateSeuilLiveCoding`.
  - **Services autonomes sans table BDD :** `SeanceService`, `SituationPedagogiqueService`, `InactivitePedagogiqueService` ➔ [services-transverses-sans-table.md](../resources/services-transverses-sans-table.md).
- **Hors-cadre propre au package :** Macro-situations et détection d'inactivité ➔ [resources/situations-et-inactivite.md](./resources/situations-et-inactivite.md).

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- Filtres, pills & pièges `ViewState` : [ui-et-parametrage.md](./ui-et-parametrage.md)
