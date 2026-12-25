# `PkgGapp` — UI & Paramétrage V3 (`ui-et-parametrage.md`)

## 1. Mode UI & Versionning
- **Version :** `0.5.0` — **Mode :** **`100 % V3`** sur les `6` entités (`modules/PkgGapp/.gapp.json`).
- **Archive V1 :** `_archive/v1/PkgGapp/` (`6` dossiers + `_shared/resources/lang/fr/PkgGapp.php`).

## 2. Vues `custom/` & Spécificités par Entité
- **`gappStudio/` (`/admin/PkgGapp/studio`, route `pkgGapp.custom.php`) :** Studio V2 complet (`sidebar-collapse`, composant Alpine `gappStudio` dans `resources/js/pkg-gapp/gappStudio.js`) : sélecteur `Select2` filtrable en header, bouton `Exporter (N)` (`meta:export`) actif dès qu'un modèle est modifié, split-button `Générer` (`make:crud` unitaire ou modale Batch `_batch_generate_modal.blade.php` avec `meta:export` final optionnel), explorateur compact `240px` repliable avec filtre `Modifiés (N)`, onglet `Champs & Toggles` avec **Drag & Drop** HTML5 (`displayOrder`), toggles `displayInTable` / `displayInForm` / `sortable` / `filterable` / `required` et modale `+ Nouveau Champ` (`_field_modal.blade.php`), **modale grand format à onglets fonctionnels SVG** (`_meta_modal.blade.php` + `_group_svg.blade.php` + `_meta_svg.blade.php`, `6` onglets `Champ` / `4` onglets `Modèle`, filtres `Natif V3` / `Actives` / `Toutes`, `Formater JSON`, navigation `← / →` inter-champs et panneau Guide contextuel intégré), et console CLI ancrée en pied de page (`position: fixed`) redimensionnable (`S/M/L` + drag). Les `6` CRUD de base restent disponibles en secours.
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
