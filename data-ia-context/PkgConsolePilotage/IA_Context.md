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
  - **Barre 2 (`5` Onglets & Vues) :** `Ma Classe`, **`Besoin d'aide`** *(masqué automatiquement si `0`)*, **`Encadrement`** *(activité en cours & Live Coding)*, `Validation`, **`Assiduité`** *(après `Validation`, masqué si `0` séance aujourd'hui)* + recherche + bouton groupé **`Éditer (N)`** *(ouvre la modale native Gapp V3 `gapp:open-bulk-edit` : édition en masse + discussion groupée sur toute la liste filtrée/recherchée ou par groupe Tutoriel)* + sélecteur **`Cadres` | `Liste`** mémorisé **indépendamment par onglet** en BDD (`tab_views`, masqué automatiquement en mode split).
- **Cadres uniformes, Actions strictement logiques, Infobulles `.aui-tooltip` & Panneau Droit Split (`_right_panel.blade.php`) :**
  - Anatomie et comportement identiques sur les `4` onglets apprenants (`Ma Classe`, `Besoin d'aide`, `Encadrement`, `Validation`) : avatar double signal + encart tâche + pied avec badge état à gauche et actions + `✎` + **`fa-tasks`** à droite.
  - **Actions logiques par état :** `Traité` clôture le suivi, repasse automatiquement `BESOIN_AIDE` ➔ `IN_PROGRESS` (`En cours`) et invalide immédiatement `StatVersionResolver` (`accompagnements`, `taches`) ; tâche `En cours` normale = uniquement `💬 Discussion` + `✎ Éditer` *(ni `Valider`, ni `Mettre en pause`)* ; doublon `MULTIPLE` = `Mettre en pause` ou `Autoriser Parallèle` ; `Validation` = un seul bouton split unifié (`Val. interm. + Pairs` par défaut + chevron `▾` pour tous les autres modes) partout (`Cadres`, `Liste`, panneau droit).
  - Chaque action AJAX affiche un spinner individuel (`fa-spinner fa-spin`) anti double-clic (`busyActions`).
  - **Panneau Droit Split (`lg:col-span-4`, fermé par défaut ➔ classe à `100 %` `lg:col-span-12`) :** `100 %` dédié à la liste contextuelle multi-tâches de l'apprenant sélectionné (`student_tasks` calculé en mémoire, `0` requête SQL ajoutée).
  - Édition complète et bulk en modale Gapp V3 (`RealisationTache`, `SuiviAccompagnement`, `Presence`, zéro `<iframe>`).
- **Sécurité & Invalidation :** accès réservé à l'équipe pédagogique *(Apprenant refusé `403`)*, toutes les actions filtrées par `WidgetActionAuthorizer`, synchronisation temps réel toutes les `3 s` via `GET consolePilotage.data?_known_version=...` (pause sur onglet caché, saisie active, `<x-ui.select>` ouvert ou action en cours).
- **Navigation :** entrée `menu:formateur:console-pilotage` (`ordre: 12`, juste sous `Tableau de bord`) déclarée dans `Modules\Core\Menus\MenuRegistry::formateurMenu()` et synchronisée dans `menu_items`.

## 4. Endpoints (`Routes/ConsolePilotageRoute.custom.php`)
- `GET /admin/console-pilotage` (`consolePilotage.index`)
- `GET /admin/console-pilotage/data` (`consolePilotage.data`, support `_known_version`)
- `GET /admin/console-pilotage/check-updates` (`consolePilotage.checkUpdates`)
- `POST /admin/console-pilotage/refresh-stats` (`consolePilotage.refreshStats`)
- `POST /admin/console-pilotage/preferences` (`consolePilotage.savePreferences`)
- `GET /admin/console-pilotage/drawer/task/{id}` (`consolePilotage.drawer.task`)
