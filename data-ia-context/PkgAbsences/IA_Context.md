# `PkgAbsences` — Contexte IA

## 1. Mission & Périmètre
Cycle de planification des séances et suivi des présences/absences des apprenants (`100 %` V3 `ActiveUI` sans table d'états en BDD ni `ViewState`) :
1. Emplois du temps (`EmploiTemp`, `full_crud`) et créneaux (`SeancePlanning` `S1`/`S2`/`S3`, `full_crud`).
2. Séances lancées (`SeanceFormation`, `full_crud`) à la demande ou par commande planifiée + Feuille d'appel temps réel (`show`).
3. Émargement apprenant (`_startup_modal` dans `admin-tw`) et appel formateur (`Presence`, `full_crud`) avec bascule/restauration des tâches associées (`PresenceTacheAbsence`, `embedded_crud`).

## 2. Entités & Nature Gapp (`generationMode`)
- **`EmploiTemp`** (`full_crud` V3 `ActiveUI`) : période formateur (`Formateur`, `AnneeFormation` *PkgFormation*), porte `SeancePlanning`.
- **`SeancePlanning`** (`full_crud` V3 `ActiveUI`) : créneau hebdomadaire (`Groupe` *PkgApprenants*), porte `SeanceFormation` (`jour_semaine` entier `1..7`).
- **`SeanceFormation`** (`full_crud` V3 `ActiveUI`) : séance datée (`onDelete('restrict')` sur `SeancePlanning`), porte `Presence`.
- **`Presence`** (`full_crud` V3 `ActiveUI`) : présence apprenant (`Apprenant` *PkgApprenants*), liée à `PresenceTacheAbsence`.
- **`PresenceTacheAbsence`** (`embedded_crud` V3 `ActiveUI`) : traçabilité des tâches basculées en absence.

## 3. Cadre & Mécanismes Réutilisables (`< 300` lignes/fichier)
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + architecture V3 (`Base3Service`, `CrudController`, `gapp-ui`, `ActiveUI`).
- **Services stateless :** `EmploiTempService` (`EmploiTempActionsTrait`, `EmploiTempFilterTrait`), `SeancePlanningService` (`ConfirmTrait`), `SeanceFormationService` (`ActionsTrait`, `AutoTrait`, `FilterTrait`), `PresenceService` (`ActionsTrait`, `StateTrait`, `FilterTrait`, `TacheSyncTrait`, `WidgetStatsTrait`).
- **Hors-cadre propre au package :** Moteur à 4 états, suivi journalier widget (`getAbsentsDuJourParGroupeEtSeance`), commande `pkg-absences:sync-seances` et synchro tâches ➔ [resources/moteur-4-etats.md](./resources/moteur-4-etats.md).
- **Transverse :** [routes-custom.md](../resources/routes-custom.md) (`pkgAbsences.custom.php`).

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- Filtres, vues `custom/`, modales `admin-tw` & permissions : [ui-et-parametrage.md](./ui-et-parametrage.md)
