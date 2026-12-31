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
  - **Barre 1 (Contexte & Pilotage Global) :** listes filtrables ActiveUI `<x-ui.select size="sm">` (`Filière` / `Groupe` / `Projet`, zéro `<select>` brut) persistées en BDD (`UserModelFilterService` + boutons icônes *Fixer* / *Effacer*), `⚡ Urgences` (persisté), `Assiduité`, badge **`En direct`** *(sans mention `3s`)* et `↻`.
  - **Barre 2 (Onglets & Vues) :** `4` onglets underline ActiveUI (`Ma Classe`, **`Besoin d'aide`** *masqué automatiquement si `0` avec retour sur `Ma Classe` après traitement*, **`Encadrement`** *activité en cours & Live Coding*, `Validation`) + recherche + sélecteur **`Cadres` | `Liste`** mémorisé **indépendamment par onglet** en BDD (`tab_views`, défaut : `Cadres` sur `Ma Classe`/`Besoin d'aide`/`Encadrement` et `Liste` sur `Validation`). Dans `Ma Classe`, pilules avec compteurs + `<x-ui.select>` **`Grouper`** (`tutoriel`, `parcours`, `situation`, `groupe`, `none`), avatar à double signal cumulatif et zéro bandeau de statistiques redondant.
- **Actions logiques, Spinners & Panneau Droit Split Intégré (`_right_panel.blade.php`, sans dock bas ni tiroir recouvrant) :**
  - Chaque action AJAX affiche un spinner individuel (`fa-spinner fa-spin`) et bloque le double-clic (`busyActions`).
  - `Traité` ne s'affiche sur une carte `Ma Classe` **que** si cette tâche précise est la seule demande d'aide de l'apprenant ; sinon bouton `N aides` ouvrant le panneau droit.
  - Clic sur un apprenant ➔ ouvre le **Panneau Droit intégré** (`lg:col-span-4` à côté de la salle `lg:col-span-8`, sans jamais couvrir la page) affichant la **liste contextuelle multi-tâches** de cet apprenant (`student_tasks` calculé en mémoire dans `ConsolePilotageService`, `0` requête SQL ajoutée), en cohabitation 1 clic avec **`Assiduité du jour`** (auto-masquée si vide).
  - Édition complète en modale Gapp V3 au double-clic ou `✎`, et `3` modales CRUD V3 natives empilables (`RealisationTache`, `SuiviAccompagnement`, `Presence`, zéro `<iframe>`).
- **Sécurité & Invalidation :** accès réservé à l'équipe pédagogique *(Apprenant refusé `403`)*, toutes les actions filtrées par `WidgetActionAuthorizer`, synchronisation temps réel toutes les `3 s` via `GET consolePilotage.data?_known_version=...` (pause sur onglet caché, saisie active, `<x-ui.select>` ouvert ou action en cours).
- **Navigation :** entrée `menu:formateur:console-pilotage` (`ordre: 12`, juste sous `Tableau de bord`) déclarée dans `Modules\Core\Menus\MenuRegistry::formateurMenu()` et synchronisée dans `menu_items`.

## 4. Endpoints (`Routes/ConsolePilotageRoute.custom.php`)
- `GET /admin/console-pilotage` (`consolePilotage.index`)
- `GET /admin/console-pilotage/data` (`consolePilotage.data`, support `_known_version`)
- `GET /admin/console-pilotage/check-updates` (`consolePilotage.checkUpdates`)
- `POST /admin/console-pilotage/refresh-stats` (`consolePilotage.refreshStats`)
- `POST /admin/console-pilotage/preferences` (`consolePilotage.savePreferences`)
- `GET /admin/console-pilotage/drawer/task/{id}` (`consolePilotage.drawer.task`)
