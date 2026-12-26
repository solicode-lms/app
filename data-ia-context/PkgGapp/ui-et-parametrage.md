# `PkgGapp` — UI & Paramétrage V3 (`ui-et-parametrage.md`)

## 1. Mode UI & Versionning
- **Version :** `0.5.0` — **Mode :** **`100 % V3`** sur les `6` entités (`modules/PkgGapp/.gapp.json`).
- **Archive V1 :** `_archive/v1/PkgGapp/` (`6` dossiers + `_shared/resources/lang/fr/PkgGapp.php`).

## 2. Vues `custom/` & Spécificités par Entité
- **`gappStudio/` (`/admin/PkgGapp/studio`, route `pkgGapp.custom.php`) :** Studio V2 modulaire (`sidebar-collapse`, Store `gappStudio` + `5` composants Alpine `resources/js/pkg-gapp/components/` + utilitaires locaux `utils/codeHighlighter.js` et `utils/auditInspector.js`). Header modèle affichant séparément `Custom View`, `Custom Code`, `Lock ouvert` et l'état d'exécution CRUD (`Parent Gapp exécuté` / `Partiel` / `Vue parente remplacée` / `Verrou Base* ouvert`). Modale MetaData (`_meta_modal.blade.php`) extensible en **Plein Écran (`100 %`)**, avec **Select2 Champ filtrable**, `6` onglets `Champ` / `4` onglets `Modèle`, édition JSON formatée sur `6` lignes avec indicateur `JSON valide`. Onglet `Audit Custom & Verrous` (`_audit_tab.blade.php`) en `2` colonnes : explorateur séparant `Custom View (Affichage Blade)`, `Custom Code (Override développeur)` et `Fichiers Base* avec Lock retiré` + filtres rapides et visionneuse lecture seule avec encart « Impact Exécution CRUD » (`CrudFileExecutionAnalyzer`). Les `6` CRUD de base restent disponibles en secours.
- **`eMetadatum/custom/_fields.blade.php` :** Visibilité dynamique (`dynamicFieldVisibility`) des `10` champs `value_*`, carte **Guide MetaData** (`MetadataGuideService`), bouton « Appliquer l'exemple », validateur JSON temps réel, fallback `$metadataGuides` compatible `EditHasMany`.
- **`eMetadatum/custom/_table.blade.php` & `_show.blade.php` :** Affiche `Cible`, `Définition` (badges `Type` + `V3`) et `Valeur` formatée (`value_preview`).
- **`eMetadataDefinition/custom/_table.blade.php` & `_show.blade.php` :** Badges `Groupe`, `Type`, `Portée`, `Natif V3` / `Non câblé V3`, exemple et fiche d'aide complète.
- **`eDataField/custom/_table.blade.php` :** Poignée drag-and-drop `displayOrder` (`EDataFieldController::updateAttributes`), libellé traduit (`translated_label`), badge `InTable` (`Oui`/`Non`), badge `Custom UI`.
- **`eModel/custom/_table.blade.php` & `_show.blade.php` :** Icône rendue, badges `V3`/`V1`/`Déverrouillé`, **`Affichage personnalisé`** et **`Traitement personnalisé`** avec détail fichier par fichier dans `_show`, et stats cliquables (`EModelService::getIndexStats()`).
- **`ePackage/custom/_table.blade.php` :** Version `.gapp.json`, compteur `V3 / Total` et nombre de modèles personnalisés.

## 3. Filtres Actifs
- `EModel` : `e_package_id` + filtres virtuels `gapp_mode`, `affichage_custom`, `traitement_custom`.
- `EDataField` : `e_model_id`, `data_type` (`FieldTypeEnum`), `calculable`.
- `EMetadatum` : `e_model_id`, `e_data_field_id`, `e_metadata_definition_id`.
- `EMetadataDefinition` : `groupe` (`MetadataGroupEnum`), `type` (`MetadataDefinitionTypeEnum`), `scope` (`MetadataScopeEnum`).
- `ERelationship` : `type` (`RelationshipTypeEnum`), `source_e_model_id`, `target_e_model_id`.
