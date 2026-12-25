# `PkgGapp` — Contexte IA

## 1. Mission & Périmètre
Moteur interne de métadonnées et de génération de code **Gapp** (`100 % V3` depuis `gapp3` `0.5.0`) : gestion des packages, modèles, champs, relations, définitions et valeurs de métadonnées, guide interactif de saisie MetaData et audit des personnalisations développeur.

## 2. Entités & Liens Inter-Packages
- **`EPackage`** (`e_packages`, V3) : Regroupe les modèles d'un module Laravel (`hasMany` ➔ `EModel`).
- **`EModel`** (`e_models`, V3) : Entité cible d'un package (`table_name`, `is_pivot_table`, attribut dynamique `icone`, audit V1/V3 + `Affichage`/`Traitement`, `hasMany` ➔ `EDataField`, `EMetadatum`, `ERelationship`).
- **`EDataField`** (`e_data_fields`, V3) : Champ ou relation d'un modèle (`data_type`, `calculable`, attributs dynamiques `displayOrder` et `displayInTable`, `hasMany` ➔ `EMetadatum`).
- **`ERelationship`** (`e_relationships`, V3) : Relation entre `sourceEModel` et `targetEModel` (`hasMany` ➔ `EDataField`).
- **`EMetadataDefinition`** (`e_metadata_definitions`, V3) : Catalogue des `97` définitions de métadonnées (`groupe`, `type`, `scope`, `default_value`, `hasMany` ➔ `EMetadatum`).
- **`EMetadatum`** (`e_metadata`, V3) : Valeur typée rattachée à un `EModel` ou un `EDataField` selon sa `EMetadataDefinition`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v3](../cadres/gapp-crud-v3/cadre-gapp-crud-v3.md).
- **Services spécialisés ajoutés :**
  - `MetadataGuideService` + `App/Data/metadata_guides.php` : fournit le statut `supported_v3`, l'aide à la saisie et l'exemple prêt à appliquer de chaque définition (`getAllGuidesKeyedByDefinitionId()`).
  - `CrudCustomizationAnalyzerService` : inspecte sur disque `modules/<Pkg>/` pour chaque `EModel` et `EPackage` la version `.gapp.json`, les verrous `Base`, les surcharges **Affichage** (`custom/` hors stubs `@extends` d'une ligne) et **Traitement** (`Service`, `Traits/`, `Controller`, `*.custom.php`, `Model`, `Request`).
  - `GappStudioService` (+ Traits `Services/Traits/GappStudio/GappStudioMutationTrait`, `GappStudioCliTrait`) & `GappStudioController` (`/admin/PkgGapp/studio`) : orchestrateur Studio V2 — `Select2` header filtrable, explorateur `EPackage ➔ EModel`, éditeur différé (`withoutGappCommands()`) des `97` définitions + attributs SQL/Eloquent (`EDataField` et `EModel`), réordonnancement Drag&Drop (`displayOrder`), création de champs, génération unitaire ou par lot (`runBatch` `make:crud` + `meta:export` optionnel) et console CLI ancrée redimensionnable (active y compris sous `APP_ENV=production` Windows pour `root`/`gapp`).
- **Commandes Artisan & CLI Gapp :** `php artisan gapp:meta-set` (`GappMetaSetCommand`), `gapp meta:status .`, `gapp meta:sync`, `gapp meta:export .`, `gapp make:crud <Model> .`, `gapp delete:crud`. `GappCommands` est appelé depuis `EDataFieldService`, `EMetadatumService` et `EMetadataDefinitionService` (court-circuité sous `app()->runningUnitTests()` ou via `withoutGappCommands()` dans Gapp Studio).

## 4. Détails à la Demande
- Structure BDD locale : [database.md](./database.md)
- Cas d'utilisation métier : [use-cases.md](./use-cases.md)
- UI & Paramétrage V3 : [ui-et-parametrage.md](./ui-et-parametrage.md)
