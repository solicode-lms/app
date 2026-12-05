# Contexte IA : Package `PkgWidgets`

## 1. Mission & Architecture Générale
Le package **`PkgWidgets`** gère le catalogue des widgets (`Widget`) et le tableau de bord personnalisé des utilisateurs (`WidgetUtilisateur`).
Il fonctionne intégralement en **V3 (`Base3Service`, `CrudController`, `gapp-ui`, `// Gapp v3`, `{{-- Gapp v3 --}}`)** avec **2 tables** et **2 Enums PHP** :
- **`widgets` (`Widget`, V3) :** paramétrage global (clé `reference`, `name`, `label`, `icon`, `ordre`, `type` via `WidgetTypeEnum`, `section` via `WidgetSectionEnum`, `is_default_visible`, `sys_color_id`, `model_id` nullable, pivot `role_widget`).
- **`widget_utilisateurs` (`WidgetUtilisateur`, V3) :** préférences individuelles stockées **paresseusement** (uniquement quand un utilisateur modifie l'ordre, la visibilité ou le titre).

## 2. Cadre « 1 Widget = 1 Classe PHP »
- **Contrats & Registre :** `Modules\PkgWidgets\Widgets\AbstractWidget` et `Modules\PkgWidgets\Widgets\WidgetRegistry`.
- **Enums :** `WidgetTypeEnum` (`card`, `table`, `liste`, `chart`) et `WidgetSectionEnum` (`suivi_taches`, `progression`, `auto_formation`, `notifications`, `planning`, `kpi`).
- **Handlers existants (`12`) :** sous `modules/PkgWidgets/Widgets/` (sans JSON DSL `parameters`, sans `SessionState` ni `WidgetOperation`).
- **Synchronisation admin :** bouton **Synchroniser depuis le code** (`POST widgets/sync-from-code` → `WidgetService::syncFromRegistry()`).

## 3. Tableau de Bord `widgetUtilisateurs` (V3)
- **Lecture directe sans écriture :** `WidgetUtilisateurService::buildDashboardListing()` lit directement les `widgets` autorisés pour les rôles de l'utilisateur et fusionne en mémoire les surcharges de `widget_utilisateurs`.
- **Deux vues avec drag & drop `ordre` :**
  - `Vue Widgets` (`_widgets.blade.php`, par défaut) : grille `card` + `table`/`liste`, drag & drop sur `[data-gapp-drag-item]`, bouton masquer `×` et menu rapide **Widgets masqués**.
  - `Vue Tableau` (`_table.blade.php`) : affiche actifs et masqués, switch `visible`, drag & drop `.sortable-button`, et édition modale V3.
- **Endpoints paresseux :** `savePreference`, `reorderPreferences`, `resetPreferences`.
- **Compatibilité V1→V3 :** `widget/_index.blade.php` (pour `Core::sysModel`) et `widgetUtilisateur/_index.blade.php` (pour `PkgAutorisation::user`) conservent un bloc autonome `START/END`.
