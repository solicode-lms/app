# `PkgGapp` — Contexte IA

## 1. Mission & Périmètre
Moteur interne de **Directives** et de génération de code **Gapp** en architecture **100 % `YAML-First SSOT`** (`gapp/` via `symfony/yaml` et `js-yaml`, zéro table SQL Gapp) : catalogue découpé en **`4` fichiers YAML** (`152` directives, `4` portées : `project`, `entity`, `attribute`, `relation` ; état binaire `is_implemented`), index IA compact auto-généré (`gapp/catalogue-directives/INDEX.md`), introspection SQL unidirectionnelle **`gapp sync .`** (`MySQL App ➔ gapp/schemas/`), commandes CLI IA (`gapp directive:set/delete/show`), **Gapp Studio** (`/admin/PkgGapp/studio`) et **Studio Gapp 100 % Natif** basé sur **`7` CRUDs YAML générés par `gapp make:crud`** (`YamlBase3Service` + `YamlRecord` avec relations `ManyToOne` / `HasMany`).

## 2. Architecture YAML-First SSOT (`gapp/`)
- **`gapp/catalogue-directives/{project,entity,attribute,relation}.yaml`** : Source Unique de Vérité (`SSOT`) des `152` directives (`slug`, `scope`, `category`, `title_fr`, `type`, `is_implemented: true | false`, `description`, `default_value`, `example_value`).
- **`gapp/catalogue-directives/INDEX.md`** : Index IA compact (1 ligne par directive), régénéré automatiquement à chaque modification.
- **`gapp/project.yaml`** : Directives globales de Niveau 0 (`project.global`) et déclaration `modules:` (tables par module).
- **`gapp/mixins/<nom>.yaml`** : Mixins réutilisables (`annee_formation`, `yaml_crud`, `auditable`, `editorial_content`) fusionnés en cascade (`mixin_1 ➔ mixin_N ➔ entité`) par `YamlSchemaLoader.js`.
- **`gapp/schemas/<Module>/<Entity>.schema.yaml`** : Schéma SQL généré en sens unique par **`gapp sync .`** (`table`, `columns`, `relations`). Les entités `storage_driver: yaml` sont autonomes et préservées par `gapp sync .`.
- **`gapp/entities/<Module>/<Entity>.yaml`** : **Directives appliquées** (`entity`, `attributes`, `relations`), éditées par Gapp Studio / Studio Natif / CLI, jamais écrasées par `gapp sync .`.
- **Stratégie de personnalisation `Zero-Stub` :** `gapp make:crud` (avec ou sans `-i`) supprime automatiquement les stubs `custom/` vides et génère `8` slots silencieux `@includeIf`, les overrides unitaires `custom/fields/<col>` & `custom/columns/<col>`, `custom_blocks`, et les champs `<x-ui.field.*>`.

## 3. Cadre & Mécanismes Réutilisables
- **Studio Gapp 100 % Natif — `7` CRUDs YAML générés (`storage_driver: yaml`, `YamlBase3Service` + relations YAML natives dans `gapp3`, zéro override d'écran complet) :**
  - `GappPackage` (`/admin/PkgGapp/gappPackages`) : packages/modules (`gapp/project.yaml` + `.gapp.json`), `form_mode: fullscreen` + onglet `EditHasMany` ➔ `GappEntity` + slot `header_actions`.
  - `GappEntity` (`/admin/PkgGapp/gappEntities`) : hub central (`ManyToOne` ➔ `GappPackage`, `form_mode: fullscreen`, colonne groupée `entite`), `3` onglets `EditHasMany` (`GappAttribute`, `GappRelation`, `GappAppliedDirective`), `custom_block` `audit_summary`, slots `header_actions` (`gapp sync`, `check:version`, `Console`), `row_actions` (`make:crud`, lien Gapp Studio), `modals` (Console CLI + Pending Changes), routes isolées `Routes/custom/pkgGapp.nativeStudio.custom.php`.
  - `GappAttribute` (`/admin/PkgGapp/gappAttributes`, `hidden_in_menu: true`) : colonnes d'entité, drag-and-drop `ordre`, `5` toggles inline rapides (`table_visible`, `in_form`, `sortable`, `filterable`, `required`) et création de champs calculables/YAML.
  - `GappRelation` (`/admin/PkgGapp/gappRelations`, `hidden_in_menu: true`) : relations d'entité (`ManyToOne`, `HasMany`, `ManyToMany`, `Polymorphic`) et édition inline de `display`.
  - `GappAppliedDirective` (`/admin/PkgGapp/gappAppliedDirectives`) : directives appliquées aux `4` portées (`project`, `entity`, `attribute`, `relation`), `on_change: server:resolve_directive_meta` (`dataCalcul`), override unitaire `custom/fields/value.blade.php`, `custom_block` `directive_guide`, validation stricte `422` et synchro `StudioPendingChangesService`.
  - `GappMixin` (`/admin/PkgGapp/gappMixins`) : CRUD complet sur `gapp/mixins/*.yaml` avec validation `symfony/yaml`.
  - `CatalogueDirective` (`/admin/PkgGapp/catalogueDirectives`) : lit/écrit les `4` fichiers `gapp/catalogue-directives/*.yaml`, toggle inline `is_implemented` et régénère `INDEX.md`.
- **Autorisations natives YAML (`PkgGappServiceProvider`) :** `Gate::before` autorise les rôles `gapp` et `admin` sur les `7` CRUDs YAML sans seeding SQL manuel ; `StudioAccessService` réserve la CLI à `root` et `gapp`.
- **Services partagés (`Services/GappStudio/`) :** `YamlGappRepository` (singleton, incluant `listAllRelations()`, `listAllAppliedDirectives()`, `listMixinEntries()`/`saveMixinYaml()`/`deleteMixinYaml()`), `StudioDirectiveOptionsService`, `StudioMetadataService`, `StudioSchemaService`, `StudioPendingChangesService`, `StudioYamlDiffService`, `StudioCliService`, `MetadataGuideService`, `CrudCustomizationAnalyzerService`.
- **Gapp Studio classique (`/admin/PkgGapp/studio`) :** conservé tel quel (`4` contrôleurs `Studio*Controller`, `Routes/custom/pkgGapp.custom.php`, vues `gappStudio/`).
- **Commandes CLI Gapp (`10` commandes) :** `sync`, `directive:set`, `directive:delete`, `directive:show`, `make:crud`, `delete:crud`, `make:all`, `make:module`, `module:status`, `check:version`.

## 4. Détails à la Demande
- Structure locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- UI & Paramétrage : [ui-et-parametrage.md](./ui-et-parametrage.md)
