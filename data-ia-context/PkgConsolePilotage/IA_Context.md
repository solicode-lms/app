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

## 3. Architecture UI « Zéro Sortie » (`ActiveUI` / `layouts.admin-tw`)
- **`3` zones permanentes sans redondance :** Barre de contexte persistée en BDD (`Filière` / `Groupe` / `Projet` via `UserModelFilterService` + boutons *Supprimer filtre* / *Fixer le filtre*) + `⚡ Urgences` (persisté via `UserPackageParametreService`) + fraîcheur (`Zone 1`), Poste Central `3` onglets enrichis (`Activité Séance`, `Encadrement & Live Coding`, `Validation` — `Zone 2`, passe en `lg:col-span-12` si la zone droite est masquée), Colonne Accompagnement `Besoin d'aide` + `Absents du jour` (`Zone 3`, masquée automatiquement si les deux blocs sont vides et masquable manuellement). Zéro grande carte KPI et zéro ruban intermédiaire.
- **Overlays natifs sans `<iframe>` :** Tiroir droit `<x-ui.drawer>` (`console-task-drawer`) pour actions rapides et bascule vers l'édition complète, et `3` modales CRUD V3 natives empilables (`console-crud-realisation-tache`, `console-crud-suivi-accompagnement`, `console-crud-presence`) avec leurs modales sœurs `_fields` / `_show` en niveau racine pour naviguer vers Éditer / Voir / Ajouter sans quitter la Console.
- **Sécurité & Invalidation :** accès réservé à l'équipe pédagogique *(Apprenant refusé `403`)*, toutes les actions filtrées par `WidgetActionAuthorizer`, fraîcheur via `StatVersionResolver`.
- **Navigation :** entrée `menu:formateur:console-pilotage` (`ordre: 12`, juste sous `Tableau de bord`) déclarée dans `Modules\Core\Menus\MenuRegistry::formateurMenu()` et synchronisée dans `menu_items`.

## 4. Endpoints (`Routes/ConsolePilotageRoute.custom.php`)
- `GET /admin/console-pilotage` (`consolePilotage.index`)
- `GET /admin/console-pilotage/data` (`consolePilotage.data`, support `_known_version`)
- `GET /admin/console-pilotage/check-updates` (`consolePilotage.checkUpdates`)
- `POST /admin/console-pilotage/refresh-stats` (`consolePilotage.refreshStats`)
- `POST /admin/console-pilotage/preferences` (`consolePilotage.savePreferences`)
- `GET /admin/console-pilotage/drawer/task/{id}` (`consolePilotage.drawer.task`)
