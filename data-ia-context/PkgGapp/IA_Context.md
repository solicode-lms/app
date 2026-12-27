# `PkgGapp` — Contexte IA

## 1. Mission & Périmètre
Moteur interne de **Directives** et de génération de code **Gapp** en architecture **100 % `YAML-First SSOT`** (`gapp/` via `symfony/yaml` et `js-yaml`, zéro table SQL Gapp) : catalogue découpé en **`4` fichiers YAML** (`152` directives, `4` portées : `project`, `entity`, `attribute`, `relation` ; état binaire `is_implemented`), index IA compact auto-généré (`gapp/catalogue-directives/INDEX.md`), introspection SQL unidirectionnelle **`gapp sync .`** (`MySQL App ➔ gapp/schemas/`), commandes CLI IA (`gapp directive:set/delete/show`), CRUDs YAML natifs (`CatalogueDirective`, `GappEntity` sur `YamlBase3Service`), et **Gapp Studio**.

## 2. Architecture YAML-First SSOT (`gapp/`)
- **`gapp/catalogue-directives/{project,entity,attribute,relation}.yaml`** : Source Unique de Vérité (`SSOT`) des `152` directives (`slug`, `scope`, `category`, `title_fr`, `type`, `is_implemented: true | false`, `description`, `default_value`, `example_value`).
- **`gapp/catalogue-directives/INDEX.md`** : Index IA compact (1 ligne par directive, `63` `Implémenté` / `89` `N'est pas implémenté`), régénéré automatiquement à chaque modification.
- **`gapp/project.yaml`** : Directives globales de Niveau 0 (`project.global`) et déclaration `modules:` (tables par module).
- **`gapp/mixins/<nom>.yaml`** : Mixins réutilisables (`annee_formation`, `yaml_crud`, `auditable`) fusionnés en cascade (`mixin_1 ➔ mixin_N ➔ entité`) par `YamlSchemaLoader.js`.
- **`gapp/schemas/<Module>/<Entity>.schema.yaml`** : Schéma SQL généré en sens unique par **`gapp sync .`** (`table`, `columns`, `relations`). Les entités `storage_driver: yaml` sont autonomes et préservées par `gapp sync .`.
- **`gapp/entities/<Module>/<Entity>.yaml`** : **Directives appliquées** (`entity`, `attributes`, `relations`), éditées par Gapp Studio / CLI / CRUDs YAML, jamais écrasées par `gapp sync .`.
- **Stratégie de personnalisation `Zero-Stub` :** `gapp make:crud` (avec ou sans `-i`) supprime automatiquement les stubs `custom/` vides et génère `8` slots silencieux `@includeIf`, les overrides unitaires `custom/fields/<col>` & `custom/columns/<col>`, `custom_blocks`, et les champs `<x-ui.field.*>`.
- *(Anciens fichiers `db_schemas/` archivés dans `_archive/db_schemas/` ; migration `2026_12_27_200000_drop_legacy_gapp_tables.php` prête pour supprimer les 6 tables MySQL `e_*`.)*

## 3. Cadre & Mécanismes Réutilisables
- **CRUDs YAML générés par `gapp make:crud` (`storage_driver: yaml`, `YamlBase3Service` + `YamlRecord`) :**
  - `CatalogueDirective` (`/admin/PkgGapp/catalogueDirectives`) : lit/écrit dans les `4` fichiers `gapp/catalogue-directives/*.yaml` et régénère `INDEX.md`.
  - `GappEntity` (`/admin/PkgGapp/gappEntities`) : liste les entités `gapp/schemas/` + `gapp/entities/` et met à jour leurs directives (`generation`, `storage_driver`, `icon`).
- **Services spécialisés :**
  - `YamlGappRepository` (singleton) : lit/écrit `gapp/` via `symfony/yaml` (zéro Eloquent `E*`), expose `value_ui`/`value_options`/`value_source`/`strict_values`/`value_pattern` et `listMixins()`.
  - `StudioDirectiveOptionsService` : résout les propositions dynamiques par entité (`mixins`, `roles`, `entities`, `entity_columns`, `entity_sections`, `entity_tabs`, `entity_table_column_groups`, `entity_handlers`, `entity_slots`, `entity_custom_blocks`, `entity_custom_overrides`, `relation_target_columns`) et valide strictement les valeurs dans `StudioMetadataService` (`422` si invalide).
  - `StudioPendingChangesService` + `StudioYamlDiffService` : suivent en YAML sans BDD (`storage/app/gapp/pending-changes.yaml` + snapshots `storage/app/gapp/snapshots/`) les directives modifiées et non générées (diff exact `old ➔ new` y compris hors Studio via snapshot/`git show HEAD:`, annulation `revert`, auto-purge via `.gapp.json` / `make:crud`) affichées dans le tiroir latéral `_pending_drawer.blade.php`.
  - `MetadataGuideService` : lit les fiches directives depuis `gapp/catalogue-directives/`.
  - `CrudCustomizationAnalyzerService` : inspecte sur disque `modules/<Pkg>/` à partir des tableaux YAML (verrous `Base`, custom `View`/`Code`, marqueur `@gapp-custom-validated`).
  - **Gapp Studio (`/admin/PkgGapp/studio`) :** `4` contrôleurs (`StudioWorkspaceController`, `StudioMetadataController`, `StudioSchemaController`, `StudioCliController`) ; affiche `generation` et `storage: yaml` (zéro badge `V3`/`V1`/`Legacy`).
- **Commandes CLI Gapp (`10` commandes) :** `sync`, `directive:set`, `directive:delete`, `directive:show`, `make:crud`, `delete:crud`, `make:all`, `make:module`, `module:status`, `check:version`.

## 4. Détails à la Demande
- Structure locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- UI & Paramétrage : [ui-et-parametrage.md](./ui-et-parametrage.md)
