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

## 3. Architecture UI « Espace Classe, Actions Logiques & Panneau Droit Split » (`ActiveUI` / `layouts.admin-tw`)
- **Entête ultra-compact (`2` barres + titre dans `topbar_title`, marges `main_class` réduites) :**
  - **Barre 1 (Contexte & Pilotage Global) :** listes filtrables ActiveUI `<x-ui.select size="sm">` (`Filière` / `Groupe` / `Projet`, zéro `<select>` brut) persistées en BDD (`UserModelFilterService` + boutons icônes *Fixer* / *Effacer*), `⚡ Urgences` (persisté), badge **`En direct`** *(sans mention `3s`)* et `↻`.
  - **Barre 2 (`5` Onglets sticky, scroll unique de page) :** `Ma Classe` *(toujours libellé)*, **`Besoin d'aide`** *(masqué si `0`)*, **`En tutorat`** *(toujours libellé, compteur = apprenants en `IN_PROGRESS` ou `REVISION_NECESSAIRE`)*, `Validation`, **`Absences`** *(toujours visible après `Validation`)* + **sélecteur `Grouper`** *(juste à gauche de `Rechercher...`, actif sur `Ma Classe` et `En tutorat` avec **`Par état`** persisté en `activite_group_by` / `encadrement_group_by`)* + champ **`Rechercher...`** ; barre d'outils contextuelle dessous (`Éditer (N)` en masse + `Cadres` | `Liste` mémorisé par onglet dans `tab_views`).
- **Cadres complets, Vocabulaire unifié `Tâche en cours`, Actions logiques & Panneau Droit Dédupliqué (`_right_panel.blade.php`) :**
  - Titre de tâche affiché **complètement sans bordure ni fond gris** (`#ordre` accentué + titre sur plusieurs lignes).
  - **Modèle multi-tâches unifié (`card_tasks` & `student_tasks[aid].tasks.all`) :** chaque cadre `Ma Classe` et le panneau droit (`Toutes (N)` par défaut) affichent toutes les tâches distinctes de l'apprenant (**En problème / Aide**, **Tâche en cours**, **Encadrement**, **À valider**), strictement **dédupliquées par `realisation_tache_id`** (si une même tâche est à la fois `En cours` et `Encadrement`, elle n'apparaît qu'une seule fois avec ses badges et actions fusionnés).
  - **Actions logiques par état :** `Besoin d'aide` = `Traité` (clôture + retour `IN_PROGRESS` sans retour auto post-Live Coding) + `En cours` + `Accompagnements` (modale filtrée) ; `Doublon` = `Mettre en pause` ou `Autoriser Parallèle` ; `Validation` = bouton split unique (`Val. interm. + Pairs` + `▾`) ; `Éditer` (inclut la discussion).
  - **Scroll unique de la page :** zéro scroll interne dans les tableaux (`.aui-console-table-wrap`), le corps d'onglet ou le panneau droit ; seule la barre d'onglets (`top-14`) et le panneau droit split (`lg:sticky lg:top-14`) restent sticky.
  - **Modales CRUD V3 complètes (zéro `<iframe>`) :** la modale `RealisationTache` embarque le vrai index complet (`isMany: false, embeddedInModal: true`, événement `gapp:filters-changed`) avec filtres natifs, puces actives, Kanban/Tableau/Évaluation et livrables.
- **Sécurité & Invalidation :** accès réservé à l'équipe pédagogique *(Apprenant refusé `403`)*, toutes les actions filtrées par `WidgetActionAuthorizer`, synchronisation temps réel toutes les `3 s` via `GET consolePilotage.data?_known_version=...` (pause sur onglet caché, saisie active, `<x-ui.select>` ouvert ou action en cours).
- **Navigation :** entrée `menu:formateur:console-pilotage` (`ordre: 12`, juste sous `Tableau de bord`) déclarée dans `Modules\Core\Menus\MenuRegistry::formateurMenu()` et synchronisée dans `menu_items`.

## 4. Endpoints (`Routes/ConsolePilotageRoute.custom.php`)
- `GET /admin/console-pilotage` (`consolePilotage.index`)
- `GET /admin/console-pilotage/data` (`consolePilotage.data`, support `_known_version`)
- `GET /admin/console-pilotage/check-updates` (`consolePilotage.checkUpdates`)
- `POST /admin/console-pilotage/refresh-stats` (`consolePilotage.refreshStats`)
- `POST /admin/console-pilotage/preferences` (`consolePilotage.savePreferences`)
- `GET /admin/console-pilotage/drawer/task/{id}` (`consolePilotage.drawer.task`)
