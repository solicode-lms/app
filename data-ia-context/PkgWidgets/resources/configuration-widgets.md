# Spécifique `PkgWidgets` : Cadre « 1 Widget = 1 Classe PHP »

L'ajout d'un widget au tableau de bord est géré exclusivement dans **`PkgWidgets`** (sans JSON DSL `parameters`, sans `SessionState` ni `WidgetOperation`).

- **Contrat & Fiabilité :** Étendre `Modules\PkgWidgets\Widgets\AbstractWidget` (`key()` utilise par défaut le nom court de la classe PHP stocké dans `widgets.reference`), implémenter `getData(User $user, ?WidgetUtilisateur $preference = null): WidgetDataResult` (retournant l'un des `7` états `WidgetEtatEnum`), définir `defaultDefinitionMetier()` / `defaultFormuleLabel()`, puis enregistrer dans `Modules\PkgWidgets\Widgets\WidgetRegistry`.
- **Classement :** `modules/PkgWidgets/Widgets/` contient `19` handlers (`6` widgets Itération 1 `W-01`..`W-06` + `13` widgets existants).
- **Enums :** `WidgetTypeEnum` (`card`, `table`, `liste`, `chart`), `WidgetSectionEnum` (`suivi_taches`, `progression`, `auto_formation`, `notifications`, `planning`, `kpi`) et `WidgetEtatEnum` (`DISPONIBLE`, `AUCUN_ENREGISTREMENT`, `DONNEE_INCOMPLETE`, `NON_CALCULABLE`, `SOURCE_EN_ERREUR`, `DONNEE_ANCIENNE`, `ACCES_INTERDIT`).
- **Lecture & Synchronisation :**
  - `POST widgets/sync-from-code` ➔ `WidgetService::syncFromRegistry()` synchronise les champs et `definition_metier` / `formule_label` / `roles`.
  - `WidgetUtilisateurService::buildDashboardListing()` fusionne en mémoire les droits `role_widget` et les surcharges paresseuses de `widget_utilisateurs`.
