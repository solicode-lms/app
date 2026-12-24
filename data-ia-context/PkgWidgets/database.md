# `PkgWidgets` — Structure Base de Données

- **`widgets` (`Widget`, V3) :** `reference`, `name`, `label`, `definition_metier` (text nullable), `formule_label` (string nullable), `icon`, `ordre`, `type` (`WidgetTypeEnum`), `section` (`WidgetSectionEnum` : `suivi_taches`, `progression`, `auto_formation`, `notifications`, `planning`, `kpi`, `recherche`), `is_default_visible`, `sys_color_id`, pivot `role_widget`.
- **`widget_utilisateurs` (`WidgetUtilisateur`, V3) :** Préférences individuelles créées paresseusement si l'utilisateur personnalise `ordre`, `visible`, `titre` ou `sous_titre`.
