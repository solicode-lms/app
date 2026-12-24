# `PkgGapp` — Contexte IA

## 1. Mission & Périmètre
Moteur interne de métadonnées et de génération de code **Gapp** (modèles, champs, relations et définitions de métadonnées pilotant `gapp meta:sync` et `gapp make:crud`).

## 2. Entités & Liens Inter-Packages
- **Modèles (`modules/PkgGapp/Models/`) :** `EPackage`, `EModel`, `EDataField`, `ERelationship`, `EMetadataDefinition`, `EMetadatum`.

## 3. Cadre & Mécanismes Réutilisables
- **Cadre suivi :** [cadre-gapp-service](../cadres/gapp-service/cadre-gapp-service.md) + [cadre-gapp-crud-v1](../cadres/gapp-crud-v1/cadre-gapp-crud-v1.md).
- **Synchronisation CLI `gapp meta:sync` (non-conversationnelle) :** `E:/laravel-builders/gapp3` charge automatiquement depuis `db_schemas/` si `e_metadata` est vide et aucune définition DB ne diverge ; en cas d'écart sur une BDD non vide, stoppe en mode non-interactif (code `2`) sans décision autonome afin de laisser le Concepteur trancher (`--export-db` vs `--from-json`).
- **Suppression propre `gapp delete:crud` :** supprime les fichiers CRUD (dont `Traits/` et `*.custom.php` avec `--force`), nettoie `PkgGapp` BDD + `db_schemas/modules.json` + JSON (`--with-metadata`), génère une migration `Schema::dropIfExists` (`--drop-migration`) et alerte sur les références transversales restantes.
- **Garde `EditHasMany` V1/V3 (`ContextGenerator::isModelCrudV3`) :** `gapp make:crud` n'injecte un onglet `EditHasMany` dans `_fields.blade.php` que si la vue `_index.blade.php` enfant porte déjà `{{-- Gapp v3 --}}` (évite les erreurs `ViewState`/`ContextState` sur un parent V3 lié à un enfant encore V1).
- **Chaîne V1 ➔ V3 (`agent-gapp` ➔ `agent-solicode-lms`) :** archivage ciblé des fichiers custom/modifiés V1 dans `_archive/v1/<PkgNom>/<Model>/` (`manifeste-v1.md`), génération V3 neuve via `gapp make:crud <Model> . -i` (`gapp-make-crud`), puis adaptation métier/V3 depuis `_archive/v1/` (`upgrate-v1-a-v3`).

## 4. À Compléter via `ia-context-dev`
- Exécuter `/ia-context-dev` sur `PkgGapp` pour détailler `database.md` et `use-cases.md`.
