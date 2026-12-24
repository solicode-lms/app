# Cas d'Utilisation & Règles Métier : `PkgAbsences`

## 1. Acteurs
- **Formateur :** Planifie son emploi du temps, confirme/lance les séances, suit en direct la séance ouverte (`AbsentsJourWidget`), valide les présences, clôture ou rouvre une séance.
- **Surveillant général :** Consulte les présences/absences du jour sur tous les groupes (`AbsentsJourWidget`, `SeancesNonFermeesWidget`) et clôture les séances ouvertes.
- **Apprenant :** Confirme sa présence au démarrage ou changement de créneau (`S1`/`S2`/`S3`), consulte ses présences et suit en lecture seule l'état d'appel du jour de son groupe dans `AbsentsJourWidget` (`W-01` sans colonne `Action`, avec nom du formateur pour contact oral en cas de problème).
- **Admin :** Consulte le suivi global (aucun droit d'appel attribué par défaut à `admin` / `admin-formateur`).

## 2. Cas d'Utilisation Principaux
- **UC-ABS-01 :** Créer, activer ou cloner un emploi du temps (le clonage crée un emploi inactif jusqu'au `31/07` avec copie des créneaux confirmés).
- **UC-ABS-02 :** Confirmer le créneau courant (ou le créer à la volée) pour ouvrir une `SeanceFormation` et initialiser la feuille d'appel.
- **UC-ABS-03 :** Émarger côté apprenant (`_startup_modal`) puis valider unitairement ou en lot côté formateur.
- **UC-ABS-04 :** Clôturer ou rouvrir une séance (avec synchronisation automatique périodique des créneaux via `pkg-absences:sync-seances`).
- **UC-ABS-05 :** Suivre en direct l'état des séances ouvertes du jour et les absents des séances clôturées dans `AbsentsJourWidget` (compteur de présences validées, liste des non validés/absents ; avec lien vers la feuille d'appel pour formateur/surveillant, et lecture seule sans colonne `Action` sur son propre groupe pour l'apprenant).

## 3. Règles Métier Stables
- Activer un nouvel `EmploiTemp` clôture automatiquement l'ancien (`date_fin = veille`, `est_actif = false`).
- `onDelete('restrict')` interdit la suppression d'un `EmploiTemp` ou d'une `SeancePlanning` liés à des `SeanceFormation`.
- Un apprenant absent bascule ses tâches `IN_PROGRESS` vers `ABSENT` (avec restauration possible via `presence_tache_absences`).
