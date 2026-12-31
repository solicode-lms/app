# `PkgConsolePilotage` — Contexte IA

## 1. Mission & Périmètre
Gère la **Console de Pilotage Opérationnelle** (`/admin/console-pilotage`, route `consolePilotage.index`) dédiée au pilotage temps réel en séance *(séparée des Tableaux de bord Tactique `T-067`, Analytique `T-068` et du Studio de Préparation `T-066`)*.
**Zéro table SQL propre en Lot 1 (`BDD-N0`) :** consomme exclusivement `PkgStatistiques` via le driver natif Gapp V3 **`storage_driver: stat`** (`Modules\Core\Services\StatBase3Service` + `Modules\Core\Models\StatRecord`).

## 2. Projections `storage_driver: stat` (`gapp/entities/PkgConsolePilotage/`)
Toutes déclarées en `generation: embedded_crud` et `hidden_in_menu: true` *(lecture seule stricte, zéro écriture)* :
- `ConsoleActiviteSeance` ➔ `stats.engagement.seance`
- `ConsoleEncadrementTuto` ➔ `stats.encadrement.tuto`
- `ConsoleValidationFile` ➔ `stats.validation.file`
- `ConsoleBesoinAide` ➔ `stats.blocage.ouverts`
- `ConsoleAbsentsJour` ➔ `stats.assiduite.jour` (`AbsentsJourStatsProvider`)

## 3. Architecture UI « Vue Classe Active & Zéro Sortie » (`ActiveUI` / `layouts.admin-tw`)
- **`3` zones permanentes sans redondance :**
  - **Zone 1 (Barre de Pilotage) :** filtres contexte persistés en BDD (`Filière` / `Groupe` / `Projet` via `UserModelFilterService` + boutons *Supprimer filtre* / *Fixer le filtre*), bouton `⚡ Urgences` avec compteur global (persisté via `UserPackageParametreService`), bouton `Assiduité` et fraîcheur.
  - **Zone 2 (Espace Classe & Poste Central, `lg:col-span-8` ou `lg:col-span-12` si Zone 3 masquée) :** `4` onglets underline ActiveUI (`Ma Classe`, `Mains levées`, `Tableau`, `Validation`) dont les compteurs se recalculent en direct en mode `Urgences` + micro-bandeau 1 ligne si main levée hors onglets `Ma Classe`/`Mains levées`. Dans `Ma Classe`, chaque pilule de classification (`Tous`, `Mains levées`, `Hors cadre`, `Parcours-N1`, `Parcours-N2`, `Parcours-N3`, `Absents`) affiche son nombre exact d'apprenants ; les apprenants sont groupés par défaut par **Tutoriel / Tâche** en Vue Classe et en Vue Liste, avec sélecteur `Grouper` persisté en BDD (`tutoriel`, `parcours`, `situation`, `groupe`, `none`), postes à **double signal cumulatif sur le même avatar** (coin bas-droit = état d'activité préservé ; coin haut-droit = main levée `fa-hand-paper` si bloqué/besoin d'aide), et bascule `Classe / Liste` persistée en BDD. Onglet `Tableau` = ce qui est actuellement au Tableau (Live Coding, tutoriel actif) et ce que font les apprenants.
  - **Zone 3 (Panneau Droit dédié `Assiduité du jour`) :** uniquement séances & absents du jour, auto-masqué si vide (et sans alerte en mode `Urgences`) et masquable manuellement.
- **Overlays natifs sans `<iframe>` :** Tiroir droit `<x-ui.drawer>` (`console-task-drawer`) pour actions rapides et bascule vers l'édition complète, et `3` modales CRUD V3 natives empilables (`console-crud-realisation-tache`, `console-crud-suivi-accompagnement`, `console-crud-presence`) avec leurs modales sœurs `_fields` / `_show` en niveau racine pour naviguer vers Éditer / Voir / Ajouter sans quitter la Console.
- **Sécurité & Invalidation :** accès réservé à l'équipe pédagogique *(Apprenant refusé `403`)*, toutes les actions filtrées par `WidgetActionAuthorizer`, synchronisation temps réel toutes les **`3 s`** via `GET consolePilotage.data?_known_version=...` (court-circuit `StatVersionResolver`, pause onglet caché / saisie active, backoff erreur).
- **Navigation :** entrée `menu:formateur:console-pilotage` (`ordre: 12`, juste sous `Tableau de bord`) déclarée dans `Modules\Core\Menus\MenuRegistry::formateurMenu()` et synchronisée dans `menu_items`.

## 4. Endpoints (`Routes/ConsolePilotageRoute.custom.php`)
- `GET /admin/console-pilotage` (`consolePilotage.index`)
- `GET /admin/console-pilotage/data` (`consolePilotage.data`, support `_known_version`)
- `GET /admin/console-pilotage/check-updates` (`consolePilotage.checkUpdates`)
- `POST /admin/console-pilotage/refresh-stats` (`consolePilotage.refreshStats`)
- `POST /admin/console-pilotage/preferences` (`consolePilotage.savePreferences`)
- `GET /admin/console-pilotage/drawer/task/{id}` (`consolePilotage.drawer.task`)
