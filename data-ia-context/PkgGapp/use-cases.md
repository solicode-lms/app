# `PkgGapp` — Cas d'Utilisation & Règles Invariantes (`use-cases.md`)

## 1. Acteurs & Cas d'Utilisation Principaux
- **Acteur :** Concepteur / Développeur (`root`, `admin`).
- **`UC-GAPP-01` Piloter les Packages & Modèles :** Consulter `ePackages` et `eModels` avec leur version `.gapp.json`, le mode (`V3` / `V1`), l'état des verrous `Base` et les indicateurs **`Affichage personnalisé`** et **`Traitement personnalisé`**.
- **`UC-GAPP-02` Structurer les Champs & Relations :** Éditer `eDataFields` (ordre `#` via glisser-déposer `displayOrder` ➔ `updateAttributes`, libellé métier traduit, `InTable`, détection `Custom UI`) et `eRelationships`, avec resynchronisation Gapp (`metaSeedByDataFieldReference`, `updateGappCrud`).
- **`UC-GAPP-03` Configurer les MetaData avec Guide Interactif :** Créer ou modifier une `EMetadatum` avec affichage conditionnel du seul champ `value_*` correspondant au type, guide métier contextuel + exemple prêt à appliquer et validation JSON en temps réel.
- **`UC-GAPP-04` Maintenir le Dictionnaire & Injecter par CLI :** Consulter `eMetadataDefinitions` (compatibilité `Natif V3` vs `Non câblé V3`, exemple, `metaExport()` auto) ou injecter par lot via `php artisan gapp:meta-set`.

## 2. Règles Métier Invariantes
- `EDataFieldService` trie par défaut sur `displayOrder` (`asc`) et réindexe automatiquement les ordres du même `e_model_id` lors d'un glisser-déposer ou d'une édition d'`ordre`.
- `EMetadatumService::dataCalcul()` pré-remplit `value_json` en création depuis `default_value` *(ou l'exemple du guide)* quand la définition est de type `Json`.
- Les appels CLI `GappCommands` (`metaSeedByDataFieldReference((string) $ref, true)`, `updateGappCrud`, `metaExport`) sont automatiquement court-circuités sous `app()->runningUnitTests()`.
- Hiérarchie `EditHasMany` V3 (ordre de génération) : `EMetadatum` ➔ `EDataField` & `EMetadataDefinition` ➔ `ERelationship` & `EModel` ➔ `EPackage`.
