# `PkgAbsences` — Contexte IA

## 1. Mission & Périmètre
Cycle de planification des séances et suivi des présences/absences des apprenants (sans table d'états en BDD) :
1. Emplois du temps (`EmploiTemp`) et créneaux (`SeancePlanning` `S1`/`S2`/`S3`).
2. Séances lancées (`SeanceFormation`) à la demande ou par commande planifiée.
3. Émargement apprenant et appel formateur (`Presence`) avec bascule/restauration des tâches associées.

## 2. Entités & Liens Inter-Packages
- **`EmploiTemp`** (`emploi_temps`) : Période formateur (`Formateur`, `AnneeFormation` *PkgFormation*), porte `SeancePlanning`.
- **`SeancePlanning`** (`seance_plannings`) : Créneau hebdomadaire (`Groupe` *PkgApprenants*), porte `SeanceFormation`.
- **`SeanceFormation`** (`seance_formations`) : Séance datée (`onDelete('restrict')` sur `SeancePlanning`), porte `Presence`.
- **`Presence`** (`presences`) : Présence apprenant (`Apprenant` *PkgApprenants*), liée à `PresenceTacheAbsence` *(PkgRealisationTache)*.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v1](../cadres/gapp-crud-v1/cadre-gapp-crud-v1.md).
- **Services réutilisables :** `EmploiTempService` (`EmploiTempActionsTrait`, `EmploiTempFilterTrait`), `SeancePlanningService`, `SeanceFormationService` (`ActionsTrait`, `AutoTrait`, `FilterTrait`), `PresenceService` (`ActionsTrait`, `StateTrait`, `FilterTrait`, `TacheSyncTrait`, `WidgetStatsTrait`).
- **Hors-cadre propre au package :** Moteur à 4 états, suivi journalier widget (`getAbsentsDuJourParGroupeEtSeance`), commande `pkg-absences:sync-seances` et synchro tâches ➔ [resources/moteur-4-etats.md](./resources/moteur-4-etats.md).
- **Transverse :** [routes-custom.md](../resources/routes-custom.md) (`pkgAbsences.custom.php`).

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- Filtres, vues `custom/` & permissions : [ui-et-parametrage.md](./ui-et-parametrage.md)
