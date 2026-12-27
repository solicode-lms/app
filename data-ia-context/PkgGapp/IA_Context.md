# `PkgGapp` — Contexte IA

## 1. Mission & Périmètre
Moteur interne de **Directives** et de génération de code **Gapp** en architecture **`YAML-First SSOT`** (`gapp/` via `symfony/yaml` et `js-yaml`) : catalogue unifié de **`150` directives** (`4` portées : `project`, `entity`, `attribute`, `relation` ; `17` catégories ; état binaire `is_implemented`), introspection SQL unidirectionnelle **`gapp sync`** (`MySQL App ➔ gapp/schemas/`), édition directe dans `gapp/entities/` et `gapp/project.yaml`, et audit des personnalisations développeur.

## 2. Architecture YAML-First SSOT (`gapp/`)
- **`gapp/catalogue-directives.yaml`** : Source Unique de Vérité (`SSOT`) des `150` directives (`slug`, `scope`, `category`, `title_fr`, `type`, `is_implemented: true | false`, `description`, `default_value`, `example_value`).
- **`gapp/project.yaml`** : Directives globales de Niveau 0 (`project.global`) et déclaration `modules:` (tables par module).
- **`gapp/schemas/<Module>/<Entity>.schema.yaml`** : Schéma SQL généré en sens unique par **`gapp sync .`** (`table`, `columns`, `relations`).
- **`gapp/entities/<Module>/<Entity>.yaml`** : **Directives appliquées** (`entity`, `attributes`, `relations`), éditées par Gapp Studio / Concepteur / IA, jamais écrasées par `gapp sync .`.
- *(Les anciens fichiers JSON `db_schemas/` sont archivés dans `_archive/db_schemas/`.)*

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md).
- **Services spécialisés :**
  - `YamlGappRepository` (`Services/GappStudio/YamlGappRepository.php`, singleton) : lit/écrit directement les fichiers YAML de `gapp/` via `symfony/yaml` sans aucune requête sur les anciennes tables `e_models` / `e_metadata*`.
  - `MetadataGuideService` : lit directement depuis `gapp/catalogue-directives.yaml` (`title_fr`, `is_implemented`, `category`, `description`, `aide_saisie`, `example_value`).
  - `CrudCustomizationAnalyzerService` : inspecte sur disque `modules/<Pkg>/` pour chaque entité la version `.gapp.json`, les verrous `Base`, les surcharges **Affichage** (`custom/`), **Traitement** (`Service`, `Traits/`, `Controller`, `*.custom.php`, `Model`, `Request`) et le marqueur officiel de validation Concepteur (`@gapp-custom-validated: YYYY-MM-DD | Raison`).
  - **Gapp Studio (`/admin/PkgGapp/studio`) :** Architecture SOLID (`YamlGappRepository`, `StudioAccessService`, `StudioCatalogService`, `StudioMetadataService`, `StudioSchemaService`, `StudioCliService`, `StudioAuditFileService`, `CrudFileExecutionAnalyzer`) injectée par `4` contrôleurs (`StudioWorkspaceController`, `StudioMetadataController`, `StudioSchemaController`, `StudioCliController`). Édite en direct les `4` portées (`Projet`, `Entité`, `Attribut`, `Relation`), filtre par état **`Implémenté` / `N'est pas implémenté`**, réordonne `display_order` par Drag&Drop, audite le code custom et exécute `gapp sync` / `gapp make:crud` (unitaire et batch).
- **Commandes CLI Gapp :** `gapp sync .`, `gapp make:crud <Model> .`, `gapp module:status [Pkg] .`, `gapp check:version [Model] .`, `gapp delete:crud`.

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- UI & Paramétrage V3 : [ui-et-parametrage.md](./ui-et-parametrage.md)
