# `PkgGapp` — Structure BDD (`database.md`)

## 1. Tables & Colonnes Clés
- **`e_packages`** (`EPackage`) : `id`, `reference` *(unique)*, `name`, `description`.
- **`e_models`** (`EModel`) : `id`, `reference` *(unique)*, `name`, `table_name`, `icon`, `is_pivot_table`, `description`, `e_package_id` *(FK ➔ `e_packages`)*. Attribut dynamique SQL : `icone` *(issu de `e_metadata.iconModel`)*.
- **`e_relationships`** (`ERelationship`) : `id`, `reference` *(unique)*, `name`, `type` *(RelationshipTypeEnum)*, `source_e_model_id`, `target_e_model_id` *(FKs ➔ `e_models`)*, `cascade_on_delete`, `is_cascade`, `column_name`, `referenced_table`, `referenced_column`, `through`, `with_column`, `morph_name`, `description`.
- **`e_data_fields`** (`EDataField`) : `id`, `reference` *(unique)*, `name`, `column_name`, `data_type` *(FieldTypeEnum)*, `field_order`, `db_nullable`, `db_primaryKey`, `db_unique`, `default_value`, `calculable`, `calculable_sql`, `description`, `e_model_id` *(FK ➔ `e_models`)*, `e_relationship_id` *(FK nullable ➔ `e_relationships`)*. Attributs dynamiques SQL : `displayOrder` et `displayInTable` *(issus de `e_metadata`)*.
- **`e_metadata_definitions`** (`EMetadataDefinition`) : `id`, `reference` *(unique)*, `name`, `title_fr`, `groupe` *(MetadataGroupEnum)*, `ui_tab`, `ui_subgroup`, `type` *(MetadataDefinitionTypeEnum)*, `scope` *(MetadataScopeEnum : `model` | `field`)*, `supported_v3`, `default_value`, `description`, `aide_saisie`, `example_value` *(Source Unique de Vérité BDD, synchronisée via `gapp3/dal/entities/EMetadataDefinition.js`)*.
- **`e_metadata`** (`EMetadatum`) : `id`, `reference` *(unique)*, `e_model_id` *(nullable)*, `e_data_field_id` *(nullable)*, `e_metadata_definition_id` *(FK ➔ `e_metadata_definitions`)*, et colonnes typées : `value_boolean`, `value_string`, `value_integer`, `value_float`, `value_date`, `value_datetime`, `value_enum`, `value_json`, `value_text`.

## 2. Synchronisation JSON ↔ BDD (`db_schemas/`)
- Schémas des tables stockés dans `db_schemas/tables/` (`e_metadata_definitions.json`, `e_metadata/*.json`, `e_package.json`, `e_model.json`, `e_data_field.json`, `e_relationship.json`).
- État vérifié avant toute opération CLI par `gapp meta:status .` et empreinte enregistrée dans `.gapp.json` racine.
