# `PkgRealisationTache` — Cas d'Utilisation

## Acteurs
- **Apprenant :** Exécute les tâches, met à jour son avancement, échange avec le formateur.
- **Formateur :** Suit l'avancement par macro-situations, détecte l'inactivité, valide tâches, Live Codings et notes N2/N3.

## Cas d'Utilisation Principaux
- **UC-01 — Suivre et valider une tâche :** Transition d'état avec audit automatique dans `HistoriqueRealisationTache` et contrôle des livrables.
- **UC-02 — Gérer absences & remédiations :** Bascule/restauration d'état liée à `PkgAbsences` et contrôle des remédiations pendantes.
- **UC-03 — Détecter les apprenants inactifs :** Auditer l'inactivité séance/jour via `InactivitePedagogiqueService` (actions réelles de l'apprenant uniquement).
- **UC-04 — Lancer le Live Coding & répartir les notes :** Déclencher `lancerLiveCodingSiEligible()` au seuil collectif et répartir les notes N2/N3 sur les UA.
