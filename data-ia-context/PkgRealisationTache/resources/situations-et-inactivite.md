# Spécifique Hors-Cadre `PkgRealisationTache` : Macro-Situations & Inactivité

## 1. `SeanceService` (Sans Table BDD)
Découpage temporel configurable (`config('etablissement.seances')`, défaut : `S1` 09h00–11h30, `S2` 11h30–14h00, `S3` 14h30–17h00). Méthodes : `getCurrentSeance()`, `getLastOrCurrentSeance()`, `getSeanceTimeRange()`, `getTodayTimeRange()`, `formatDuree()`.

## 2. `SituationPedagogiqueService` & `SITUATION_WORKFLOW_MAP`
Constantes : `SITUATION_TRAVAIL` (`IN_PROGRESS`, `REVISION_NECESSAIRE`, `EN_REMEDIATION`, `IN_LIVE_CODING`), `SITUATION_BLOCAGE` (`EN_REMEDIATION`, `REVISION_NECESSAIRE`, `LATE`), `SITUATION_ATTENTE` (`TO_APPROVE`, `READY_FOR_LIVE_CODING`, `A_VALIDER_LIVE_CODING`), `SITUATION_TERMINEE` (`APPROVED`, `NOT_VALIDATED`, `VALIDE_INTERMEDIAIRE`), `SITUATION_PAUSE_ABSENCE` (`PAUSED`, `ABSENT`), `SITUATION_INACTIF_SEANCE`, `SITUATION_INACTIF_JOUR`, `SITUATION_CUSTOM`.

## 3. `InactivitePedagogiqueService::getInactiviteData()`
- Analyse `HistoriqueRealisationTache` sur la plage de `SeanceService`.
- Ne retient que les actions de l'apprenant (`user_id = apprenants.user_id`) pour ne pas masquer l'inactivité par des actions formateur.
- Sélectionne 1 tâche prioritaire (`findPrioritaryTaskForInactiveApprenant` : En cours > 1re TODO > Dernière modifiée).

## 4. `TacheAffectationService` (Progression Classe)
Exclut `PAUSED`, `NOT_VALIDATED` et `ABSENT` du dénominateur de `pourcentage_realisation_cache`.
