# Cadre Gapp Service (`BaseService` & `Base3Service`)

Mécanisme commun généré par Gapp pour la couche métier de tous les packages.

## 1. Socle Commun
- **`BaseService`** (V1) et **`Base3Service`** (V3 avec `StatsTrait` et `paginateStateless()`).
- Les classes `Base[Model]Service.php` sont générées et protégées ; toute logique métier s'écrit dans `[Model]Service.php` et ses Traits (`Services/Traits/[Model]/`, `< 300` lignes par fichier).

## 2. Points d'Extension Standards
- **Hooks CRUD :** `beforeCreateRules`, `afterCreateRules`, `beforeUpdateRules`, `afterUpdateRules`, `beforeDeleteRules`.
- **Requêtes & Tri :** `allQuery()`, `defaultSort()`, `$index_with_relations`, `$fieldsSearchable`.
- **Calculs statistiques Widgets (`PkgWidgets`) :** Tout calcul statistique de widget vit dans le Service du modèle responsable via un ou plusieurs Traits `*Widget*Trait.php` (`< 300` lignes par Trait), sans requête métier dans `PkgWidgets/Widgets/`.
- **Blocages métier :** `throw new BlException("...")`.
- **Encapsulation :** Ne jamais requêter directement le Model d'un autre package ; passer par `app(AutreService::class)`.
