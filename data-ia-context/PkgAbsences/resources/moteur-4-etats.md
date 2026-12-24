# Spécifique Hors-Cadre `PkgAbsences` : Moteur à 4 États Calculés

`PkgAbsences` ne stocke aucune table d'états en BDD. Le statut d'une `Presence` est calculé dynamiquement par `PresenceService::getStatut($presence)` (`PresenceStateTrait`) :

- **`EN_ATTENTE` (`STATUT_EN_ATTENTE`) :** Séance ouverte, ni confirmation apprenant ni décision formateur.
- **`A_VERIFIER` (`STATUT_A_VERIFIER`) :** `confirme_apprenant_at` renseigné par l'apprenant, ou activité détectée via `HistoriqueRealisationTacheService` (`hasActivitePedagogiquePendantSeance()`), en attente de validation formateur.
- **`PRESENT` (`STATUT_PRESENT`) :** `est_present = true` (ou `À vérifier` lors de `cloturerSeance()`).
- **`ABSENT` (`STATUT_ABSENT`) :** `est_present = false` (ou `EN_ATTENTE` basculé lors de `cloturerSeance()`).

## Synchronisation Tâches sur Absence (`PresenceTacheSyncTrait`)
- Passage à `ABSENT` : bascule les tâches `PresenceService::$workflowCodesTachesABasculerSurAbsence` (`['IN_PROGRESS']`) vers `ABSENT` et trace l'état précédent dans `presence_tache_absences`.
- Correction `Absent ➔ Présent` : restaure les tâches tracées dans `presence_tache_absences`.

## Suivi Journalier pour Widgets (`PresenceWidgetStatsTrait`)
- `getAbsentsDuJourParGroupeEtSeance($formateurId, $date, $groupeIds)` alimente `AbsentsJourWidget` (`PkgWidgets`).
- **Séances ouvertes :** toutes incluses en priorité avec compteur de validés (`PRESENT` + `A_VERIFIER`), liste des absents déjà marqués (`ABSENT`) et partition des non validés (`EN_ATTENTE`) en 2 groupes : non validés habituels (`non_valides_nouveaux`) puis, en fin de liste, non validés déjà absents lors de la séance passée du jour ou d'hier `J-1` (`non_valides_deja_absents`).
- **Séances clôturées :** incluses uniquement lorsqu'au moins un apprenant est `ABSENT`.
