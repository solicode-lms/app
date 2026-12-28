# `PkgGapp` — Contexte IA

## 1. Mission & Périmètre
Moteur interne de **Directives** et de génération de code **Gapp** en architecture **100 % `YAML-First SSOT`** (`gapp/` via `symfony/yaml` et `js-yaml`, zéro table SQL Gapp) : catalogue découpé en **`4` fichiers YAML** (`152` directives, `4` portées : `project`, `entity`, `attribute`, `relation` ; état binaire `is_implemented`), index IA compact auto-généré (`gapp/catalogue-directives/INDEX.md`), introspection SQL unidirectionnelle **`gapp sync .`** (`MySQL App ➔ gapp/schemas/`), commandes CLI IA (`gapp directive:set/delete/show`), **`VS Directives` (Studio V2)** (`/admin/PkgGapp/vs-directives`, accès strict `gapp` et `root`), **Gapp Studio V1** (`/admin/PkgGapp/studio`, gelé en attente du Lot 4.4 de suppression) et **`8` CRUDs YAML générés par `gapp make:crud`** (`YamlBase3Service` + `YamlRecord` avec relations `ManyToOne` / `HasMany`).

## 2. Architecture YAML-First SSOT (`gapp/`)
- **`gapp/catalogue-directives/{project,entity,attribute,relation}.yaml`** : Source Unique de Vérité (`SSOT`) des `152` directives (`slug`, `scope`, `category`, `title_fr`, `type`, `is_implemented: true | false`, `description`, `default_value`, `example_value`).
- **`gapp/catalogue-directives/INDEX.md`** : Index IA compact (1 ligne par directive), régénéré automatiquement à chaque modification.
- **`gapp/project.yaml`** : Directives globales de Niveau 0 (`project.global`) et déclaration `modules:` (tables par module).
- **`gapp/mixins/<nom>.yaml`** : Mixins réutilisables (`annee_formation`, `yaml_crud`, `auditable`, `editorial_content`) fusionnés en cascade (`mixin_1 ➔ mixin_N ➔ entité`) par `YamlSchemaLoader.js`.
- **`gapp/schemas/<Module>/<Entity>.schema.yaml`** : Schéma SQL généré en sens unique par **`gapp sync .`** (`table`, `columns`, `relations`). Les entités `storage_driver: yaml` sont autonomes et préservées par `gapp sync .`.
- **`gapp/entities/<Module>/<Entity>.yaml`** : **Directives appliquées** (`entity`, `attributes`, `relations`), éditées par Gapp Studio / Studio Natif / CLI, jamais écrasées par `gapp sync .`.
- **Stratégie de personnalisation `Zero-Stub` :** `gapp make:crud` (avec ou sans `-i`) supprime automatiquement les stubs `custom/` vides et génère `8` slots silencieux `@includeIf`, les overrides unitaires `custom/fields/<col>` & `custom/columns/<col>`, `custom_blocks`, et les champs `<x-ui.field.*>`.

## 3. Cadre & Mécanismes Réutilisables
- **Studio Gapp 100 % Natif & `VS Directives` (Studio V2) — `8` CRUDs YAML générés (`storage_driver: yaml`, `YamlBase3Service`) :**
  - `GappPackage`, `GappEntity`, `GappAttribute`, `GappRelation`, `GappAppliedDirective`, `GappMixin`, `CatalogueDirective` : `7` CRUDs existants (routes `Routes/custom/pkgGapp.nativeStudio.custom.php`).
  - **`FicheIaDirective`** (`/admin/PkgGapp/ficheIaDirectives`, stockage `gapp/fiches-ia/<REF>.yaml`) : `8e` CRUD asynchrone d'échanges Concepteur ↔ Agent IA (sans LLM), avec suppression libre de tout message envoyé, instantané de contexte auto-joint et détection automatique de la réponse IA (`6` sections).
- **Workbench `VS Directives` (`/admin/PkgGapp/vs-directives`, routes `Routes/custom/pkgGapp.vsDirectives.custom.php`) :**
  - Accès strictement réservé aux rôles **`gapp`** et **`root`** (`403` pour tout autre rôle).
  - Architecture en `3` couches agnostique du stockage : `2` contrôleurs fins (`Controllers/VsDirectives/VsDirectivesController`, `VsDirectivesFicheIaController`), **`5` services transverses `< 240` lignes** (`Services/VsDirectives/` : `DirectiveValidationService`, `PendingGenerationService`, `IaDirectiveProcessorService`, `GappCliRunnerService`, `CrudCustomizationAuditService`) consommant exclusivement la couche Service des `8` CRUDs Native.
  - Ergonomie IDE `100vh` (`resources/views/vsDirectives/`, `resources/js/vs-directives/registerVsDirectives.js`, sprites SVG partagés `PkgGapp::svg.*`) sur le **`4e` thème global ActiveUI `vscode-dark`** : Explorateur, Palette SVG par Catégorie avec glisser-déposer, Éditeur *Settings UI* sans modale, Panneau droit `Fiches IA` & `Guide`, Console CLI dockée et Status Bar.
- **Autorisations natives YAML (`PkgGappServiceProvider`) :** `Gate::before` autorise `root` et `gapp` sur les `8` CRUDs YAML (`admin` exclu de `ficheIaDirective` et de `VS Directives`).
- **Gapp Studio V1 (`/admin/PkgGapp/studio`) :** conservé intact pendant la transition (`Controllers/GappStudio/`, `Services/GappStudio/`, `resources/views/gappStudio/`, `Routes/custom/pkgGapp.custom.php`) en attente du Lot `4.4` de suppression.
- **Commandes CLI Gapp (`10` commandes) :** `sync`, `directive:set`, `directive:delete`, `directive:show`, `make:crud`, `delete:crud`, `make:all`, `make:module`, `module:status`, `check:version`.

## 4. Détails à la Demande
- Structure locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- UI & Paramétrage : [ui-et-parametrage.md](./ui-et-parametrage.md)
