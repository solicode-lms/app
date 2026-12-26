# `PkgGapp` — Contexte IA

## 1. Mission & Périmètre
Moteur interne de métadonnées et de génération de code **Gapp** (`100 % V3` depuis `gapp3` `0.5.0`) : gestion des packages, modèles, champs, relations, définitions et valeurs de métadonnées, guide interactif de saisie MetaData et audit des personnalisations développeur.

## 2. Entités & Liens Inter-Packages
- **`EPackage`** (`e_packages`, V3) : Regroupe les modèles d'un module Laravel (`hasMany` ➔ `EModel`).
- **`EModel`** (`e_models`, V3) : Entité cible d'un package (`table_name`, `is_pivot_table`, attribut dynamique `icone`, audit V1/V3 + `Affichage`/`Traitement`, `hasMany` ➔ `EDataField`, `EMetadatum`, `ERelationship`).
- **`EDataField`** (`e_data_fields`, V3) : Champ ou relation d'un modèle (`data_type`, `calculable`, attributs dynamiques `displayOrder` et `displayInTable`, `hasMany` ➔ `EMetadatum`).
- **`ERelationship`** (`e_relationships`, V3) : Relation entre `sourceEModel` et `targetEModel` (`hasMany` ➔ `EDataField`).
- **`EMetadataDefinition`** (`e_metadata_definitions`, V3) : Source Unique de Vérité (`SSOT`) des `97` définitions de métadonnées (`title_fr`, `groupe`, `ui_tab`, `ui_subgroup`, `type`, `scope`, `supported_v3`, `default_value`, `description`, `aide_saisie`, `example_value`, `hasMany` ➔ `EMetadatum`).
- **`EMetadatum`** (`e_metadata`, V3) : Valeur typée rattachée à un `EModel` ou un `EDataField` selon sa `EMetadataDefinition`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md).
- **Services spécialisés ajoutés :**
  - `MetadataGuideService` : lit directement depuis la BDD `e_metadata_definitions` (`title_fr`, `supported_v3`, `ui_tab`, `ui_subgroup`, `description`, `aide_saisie`, `example_value`) via `getAllGuidesKeyedByDefinitionId()`.
  - `CrudCustomizationAnalyzerService` : inspecte sur disque `modules/<Pkg>/` pour chaque `EModel` et `EPackage` la version `.gapp.json`, les verrous `Base`, les surcharges **Affichage** (`custom/` hors stubs `@extends` d'une ligne), **Traitement** (`Service`, `Traits/`, `Controller`, `*.custom.php`, `Model`, `Request`) et le marqueur officiel de validation Concepteur (`@gapp-custom-validated: YYYY-MM-DD | Raison`, exposant `validated_files_meta`, `*_all_validated`, `all_custom_validated`).
  - **Gapp Studio (`/admin/PkgGapp/studio`) :** Architecture SOLID sans classe monolithique : **`7` Services indépendants** (`Services/GappStudio/` : `StudioAccessService`, `StudioCatalogService`, `StudioMetadataService`, `StudioSchemaService`, `StudioCliService`, `StudioAuditFileService`, `CrudFileExecutionAnalyzer`) injectés par **`4` Contrôleurs spécialisés** (`Controllers/GappStudio/` : `StudioWorkspaceController`, `StudioMetadataController`, `StudioSchemaController`, `StudioCliController` + concern `AuthorizesGappStudio`). Offre le sélecteur `Select2` Modèle & Champ, l'éditeur différé (`withoutGappCommands()`) des `97` définitions (dont JSON formaté + validation en direct), l'explorateur + visionneuse de code lecture seule (`audit-file` à liste blanche stricte) distinguant `Custom View`, `Custom Code` (override développeur vs `Base*` déverrouillé) et l'impact d'exécution CRUD (`Garde parent` / `Partiel` / `Remplace parent` / `Non exécuté V3`), la création/ordre Drag&Drop `displayOrder`, le batch `make:crud` + `meta:export` et la console CLI ancrée (active sous `APP_ENV=production` Windows pour `root`/`gapp`).
- **Commandes Artisan & CLI Gapp :** `php artisan gapp:meta-set` (`GappMetaSetCommand`), `gapp meta:status .`, `gapp meta:sync`, `gapp meta:export .`, `gapp make:crud <Model> .`, `gapp delete:crud`. `GappCommands` est appelé depuis `EDataFieldService`, `EMetadatumService` et `EMetadataDefinitionService` (court-circuité sous `app()->runningUnitTests()` ou via `withoutGappCommands()` dans Gapp Studio).

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- UI & Paramétrage V3 : [ui-et-parametrage.md](./ui-et-parametrage.md)
