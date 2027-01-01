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
  - **Barre 1 (Contexte & Pilotage Global) :** listes filtrables ActiveUI `<x-ui.select size="sm">` (`Filière` / `Groupe` / `Projet`, zéro `<select>` brut) persistées en BDD (`UserModelFilterService` + boutons icônes *Fixer* / *Effacer*), rappel doux **`N séance(s) à clôturer`**, `⚡ Urgences` (persisté), badge **`En direct`** et `↻`, plus bandeau résilient de mode hors-ligne (`#console-network-offline-banner`).
  - **Barre 2 (`7` Onglets sticky, scroll unique de page) :** `Ma Classe` *(titre toujours affiché)*, **`Besoin d'aide`** *(masqué si `0`)*, **`Tutoriel`** (`N1`) | **`Prototype`** (`N2`) | **`Réalisation`** (`N3`) *(compteur `IN_PROGRESS` / `REVISION_NECESSAIRE` ; en mode split `isRightPanelVisible()`, seul l'onglet parmi ces `3` avec le plus grand nombre garde son libellé via `dominantPhaseTab()`)*, `Validation`, **`Absences`** *(toujours visible après `Validation`)* + **sélecteur `Grouper`** *(dont `Paliers (Imiter / Adapter / Transposer)` persisté)* + champ **`Rechercher...`** ; barre d'outils contextuelle dessous (`Éditer (N)` en masse + **`Avatars` | `Cadres` | `Liste`** mémorisé par onglet dans `tab_views`, `Avatars` masqué sur `Absences`).
- **Composants UI Unifiés (`_student_avatar.blade.php`, `_student_card.blade.php`, `_right_panel.blade.php`) :**
  - **Vue `Avatars` :** tuile compacte `.aui-avatar-tile` partagée sur les `6` onglets apprenants (`profile_image` avec repli initiales, anneau SVG fin d'état réel `avatarRingStroke` / `avatarRingDasharray`, pastille présence, `1` badge prioritaire et bulle `.aui-avatar-hovercard` multi-lignes avec Nom/Prénom complet).
  - **Vue `Cadres` unifiée :** bordure gauche colorée (`3.5 px`), même entête anneau SVG + étiquette de palier explicite (`Imiter · Tutoriel`, `Adapter · Prototype`, `Transposer · Réalisation`), `display_tasks` unifié sans boîte ni fond gris, et pied d'actions contextuelles par onglet.
  - **Panneau Droit Split Unifié (`_right_panel.blade.php`) :** entête avec anneau SVG, bascule `Présent ↔ Absent` en `1` clic (`PATCH presences.changerStatut`), onglets **`Tâches (N)` | `Compétences`** *(chargement lazy APC via `GET consolePilotage.apprenant.competences` avec accordéon micro-compétences et rythme honnête `—`)* et actions dédupliquées par `realisation_tache_id`.
  - **Modales CRUD V3 complètes (zéro `<iframe>`) :** `RealisationTache`, `SuiviAccompagnement` et `Presence` empilables + bulk edit (`gapp:open-bulk-edit`).
- **Sécurité & Invalidation :** accès réservé à l'équipe pédagogique *(Apprenant refusé `403`)*, toutes les actions filtrées par `WidgetActionAuthorizer`, synchronisation temps réel toutes les `3 s` via `GET consolePilotage.data?_known_version=...` (pause sur onglet caché, saisie active, `<x-ui.select>` ouvert ou action en cours).
- **Navigation :** entrée `menu:formateur:console-pilotage` (`ordre: 12`, juste sous `Tableau de bord`) déclarée dans `Modules\Core\Menus\MenuRegistry::formateurMenu()` et synchronisée dans `menu_items`.

## 4. Endpoints (`Routes/ConsolePilotageRoute.custom.php`)
- `GET /admin/console-pilotage` (`consolePilotage.index`)
- `GET /admin/console-pilotage/data` (`consolePilotage.data`, support `_known_version`)
- `GET /admin/console-pilotage/check-updates` (`consolePilotage.checkUpdates`)
- `POST /admin/console-pilotage/refresh-stats` (`consolePilotage.refreshStats`)
- `POST /admin/console-pilotage/preferences` (`consolePilotage.savePreferences`)
- `GET /admin/console-pilotage/drawer/task/{id}` (`consolePilotage.drawer.task`)
- `GET /admin/console-pilotage/apprenant/{id}/competences` (`consolePilotage.apprenant.competences`)
