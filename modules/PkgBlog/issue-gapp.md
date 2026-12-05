# Issue Gapp : DataGrid Multi-Vues (`reloadOnViewTypeChange`, `hiddenWidgets`) & Drag & Drop Tableau / Cartes

- **Statut :** open
- **Date et heure :** 2026-12-05 21:40
- **Issue précédente :** [5.issue-gapp-2026-12-05-20h31.md](./issues_closed/5.issue-gapp-2026-12-05-20h31.md)

## 1. Évolutions `gapp-ui` (`dataGrid.js` & `admin.css`)

- **Bascule multi-vues dynamique :** [dataGrid.js](../../resources/js/gapp-ui/alpine/dataGrid.js) ajoute `reloadOnViewTypeChange` dans `setViewType()` pour recharger `fetchItems()` lorsqu'une vue alternative (`widgets`) filtre ou rend les cartes côté serveur.
- **Drag & Drop multi-conteneur & clé configurable :** [dataGrid.js](../../resources/js/gapp-ui/alpine/dataGrid.js) ajoute `dragItemKey`, `urls.reorder` et `hiddenWidgets`, et généralise `dragStartOrdre()` sur `[data-gapp-drag-item], tr` ; les styles correspondants vivent dans [admin.css](../../resources/css/admin.css).

## 2. Pilote Référence `PkgWidgets` (`Widget` & `WidgetUtilisateur` V3)

- **Catalogue `Widget` V3 & Enums :** [BaseWidget.php](../PkgWidgets/Models/Base/BaseWidget.php), [WidgetTypeEnum.php](../PkgWidgets/Enums/WidgetTypeEnum.php), [WidgetSectionEnum.php](../PkgWidgets/Enums/WidgetSectionEnum.php), [BaseWidgetService.php](../PkgWidgets/Services/Base/BaseWidgetService.php), [BaseWidgetController.php](../PkgWidgets/Controllers/Base/BaseWidgetController.php) et [widget/_index.blade.php](../PkgWidgets/resources/views/widget/_index.blade.php) (bouton `Synchroniser depuis le code`).
- **Tableau de bord `WidgetUtilisateur` V3 (Lecture directe + Surcharges paresseuses) :** [WidgetUtilisateurService.php](../PkgWidgets/Services/WidgetUtilisateurService.php), [BaseWidgetUtilisateurController.php](../PkgWidgets/Controllers/Base/BaseWidgetUtilisateurController.php), [widgetUtilisateur/_index.blade.php](../PkgWidgets/resources/views/widgetUtilisateur/_index.blade.php), [widgetUtilisateur/_table.blade.php](../PkgWidgets/resources/views/widgetUtilisateur/_table.blade.php) et [widgetUtilisateur/_widgets.blade.php](../PkgWidgets/resources/views/widgetUtilisateur/_widgets.blade.php).
- **Validation pilote :** [WidgetUtilisateurV3Test.php](../../tests/Feature/PkgWidgets/WidgetUtilisateur/WidgetUtilisateurV3Test.php).
