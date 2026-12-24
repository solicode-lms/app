# `PkgWidgets` — Contexte IA

## 1. Mission & Périmètre
Gère le catalogue des widgets (`Widget`) et les tableaux de bord personnalisés (`WidgetUtilisateur`) en mode **100 % V3**, selon le modèle **« 1 Widget = 1 Classe PHP »**.

## 2. Entités & Liens Inter-Packages
- **`Widget`** (`widgets`, V3) : Paramétrage global (`WidgetTypeEnum`, `WidgetSectionEnum` incluant `recherche`, `is_default_visible`, `is_active` à `false` par défaut lors de `syncFromRegistry()`, `definition_metier`, `formule_label`, `sys_color_id`, pivot `role_widget` ➔ `PkgAutorisation::Role`, `Core::SysColor`). Seuls les widgets `is_active = true` sont affichés dans `WidgetUtilisateurService`.
- **`WidgetUtilisateur`** (`widget_utilisateurs`, V3) : Préférences individuelles stockées paresseusement (`ordre`, `visible`, `titre`, `sous_titre` ; ➔ `PkgAutorisation::User`).

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md).
- **Initialisation & priorité BDD :** `WidgetService::syncFromRegistry()` crée uniquement les nouveaux widgets absents de `widgets`. Dès qu'un widget existe en BDD, la configuration BDD (`role_widget`, libellés, section, etc.) prime sur les classes PHP (`AbstractWidget`).
- **Organisation physique :** Les classes PHP concrètes de `Widgets/` sont rangées par sous-dossier de `WidgetSectionEnum` (`Planning/`, `Progression/`, `Notifications/`, `AutoFormation/`, `Kpi/`, `SuiviTaches/`, `Recherche/`).
- **Contrat de fiabilité & Détail :** `WidgetEtatEnum` (`7` états), `WidgetDataResult`, `AbstractWidget::canAccessDetail(User $user)` et `defaultDetailRoute(User $user, ?WidgetFilterContext $context = null)`.
- **Filtres Tableau de Bord (`WidgetFilterContext`) :** Bandeau activé pour **tous les utilisateurs** (`Projet` pour tous, `Filiere` + `Groupe` si `> 1` pour formateur, tous filtres en scope global). Transmis à l'ensemble des `29` widgets (existants et recherche), avec persistance serveur `UserModelFilter` + URL.
- **Widgets Formateur Itération 3+ :** `ProjetsActifsFormateurWidget` (`IND-16`), `EncadrementTacheKpiWidget` (KPI), `ActiviteGroupeSeanceWidget` (`W-03`, ex-`DebutSeanceTachesActivesWidget`, vue `grouped_activite_groupe_seance.blade.php` à 3 zones `Titre` / `Zone Indicateur` / `Zone Action` avec contrôle 4 modes `full` / `indicators` / `actions` / `title` via `_display_mode_controls.blade.php`, projets actifs `RealisationProjet != DONE` indépendamment de `date_fin`, exclusion des tâches `IN_LIVE_CODING` / `READY_FOR_LIVE_CODING` de l'alerte `Grands problèmes`, suivi `Besoin d'aide` persistant via `suivi_accompagnements.est_traite = false` avec bouton `Traité` en 1 clic, regroupement `Parcours-N1`/`N2`/`N3` par tâche, `Absents` en groupe dédié, vue agrégée `Admin`), `EncadrementTacheEnCoursWidget` (ex-`W-05`, couvre `Live Coding N1` + repli actif `N2`/`N3` via `TacheAffectationEncadrementWidgetTrait` + ajustement inline de `seuil_live_coding` via `_encadrement_summaries.blade.php`, vue `table` + 4 modes), `TachesAEvaluerWidget` (`W-04` `Live Coding · Tuto` / `Tâche normale` avec `#ordre` dans le sous-titre, trié `Priorité ➔ pairs_eligibles_count DESC ➔ ancienneté ASC`, badge `Pairs : N`, max 2 colonnes) et `RemediationBlocageWidget` (`W-06` **« Besoin d'aide & Blocages »**, vue `besoin_aide_blocages.blade.php` pour Formateur avec onglets `À accompagner (N)` / `Traités (M)` sur 3 colonnes, suivi persistant `suivi_accompagnements.est_traite = false` avec boutons Formateur `Traité`, `En cours` (`IN_PROGRESS` sans clôturer le suivi), `Rouvrir` et lien `Journal complet` vers `IND-105`/`remediations.index`, + repli `table.blade.php` et boutons Apprenant `Demander aide` / `Reprendre en cours`).
- **En-têtes & Grille Widgets :** `.gapp-widget-card-shell .card-header::after` neutralisé pour coller `.card-tools` à droite près de `×`, bouton Info sans texte `Guide`, icônes `fa-angle-double-down`/`up` (hauteur liste) + `fa-columns` (`1 ↔ 2` col) avec réindexation automatique en tête de ligne (`WidgetUtilisateurService::alignRowOrderOnExpand`) lors du passage à `2` colonnes depuis la droite.
- **Règle obligatoire Auto-Refresh :** Tout widget s'appuyant sur des tables métier (incluant `suivi_accompagnements`) doit déclarer ces tables dans `WidgetUtilisateurService::getRefreshVersionHash()`.
- **Widgets Recherche (`IND-100` à `IND-108`) :** `AbstractRechercheWidget` + 9 widgets sous `Widgets/Recherche/` (anonymisation stricte pour `chercheur`).

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- Tableau de bord & endpoints V3 : [ui-et-parametrage.md](./ui-et-parametrage.md)
