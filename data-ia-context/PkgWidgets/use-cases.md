# `PkgWidgets` — Cas d'Utilisation

## Acteurs
- **Admin / Root :** Initialise les nouveaux widgets absents de la BDD (`widgets/sync-from-code`) et configure librement `role_widget` et les paramètres dans `widgets`.
- **Surveillant général (`surveillant-general`) :** Consulte `W-01` (`AbsentsJourWidget` : suivi en direct des séances ouvertes + absents des séances clôturées) et `W-02` (`SeancesNonFermeesWidget`) sur tous les groupes, et exécute `Valider confirmés` ou `Clôturer`.
- **Formateur / Évaluateur :** Suit la séance ouverte en direct (`W-01`, validés vs liste des non validés avec lien vers `seanceFormations.show`), suit les tâches actives par apprenant (`W-03`, avec badge `Absent` issu de `PkgAbsences` et lien vers les tâches en cours), la file d'évaluation (`W-04`), le Live Coding collectif (`W-05`) et les remédiations (`W-06`).
- **Apprenant :** Suit `W-01` (`AbsentsJourWidget` en lecture seule sur son propre `Groupe`, même vue que le formateur sans colonne `Action`, avec nom du formateur pour alerte orale hors app), suit `W-05` en lecture, reprend une tâche `ABSENT` (`IN_PROGRESS`), demande une aide volontaire (`EN_REMEDIATION`) depuis `W-06` et filtre par `Projet`.
- **Chercheur (`chercheur`) :** Consulte les `9` widgets `IND-100`..`IND-108` en lecture seule anonymisée, filtre par `Filiere`/`Groupe`/`Projet` et ouvre les pages de détail `PkgTableauBord` V3.

## Cas d'Utilisation Principaux
- **UC-01 — Initialiser les nouveaux widgets :** `POST widgets/sync-from-code` (`WidgetService::syncFromRegistry()`), sans écraser la configuration BDD existante.
- **UC-02 — Personnaliser son tableau de bord :** Enregistrer ordre, visibilité ou titre en mode paresseux, ou réinitialiser.
- **UC-03 — Actions rapides Itération 1 :** Clôturer séance, valider confirmés, reprendre depuis `ABSENT`, passer en `EN_EVALUATION`, valider Live Coding collectif et demander aide `EN_REMEDIATION` avec rafraîchissement Live (`gapp-widget-refresh`).
- **UC-04 — Pilotage Recherche Itération 2 (`IND-100`..`IND-108`) :** Filtrer les widgets `recherche` via `WidgetFilterContext` et consulter les détails anonymisés en AdminLTE V3 (contrôle d'accès dynamique via `role_widget`).
- **UC-05 — Aperçu Tableau de Bord Apprenant (Lecture Seule) :** Le Formateur (sur ses groupes uniquement) ou l'Admin sélectionne un `apprenant_id` dans le bandeau de filtres pour consulter en lecture seule stricte le tableau de bord exact de cet apprenant (cumulable avec `projet_id`, sans aucune personnalisation ni action mutation possible).
