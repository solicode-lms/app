---
name: dev_v3
description: Conçoit, migre et maintient les fonctionnalités CRUD V3 de Solicode LMS basées sur Laravel, AdminLTE, la librairie réactive Alpine.js gapp-ui et iziModal (sans ViewState ni resources/js/crud), tout en préservant les classes Base/ et en préparant le standard Gapp V3.
version: 1.0.0
inspiration:
  source: "anthropic/claude-plugins-official"
  plugin: "feature-dev"
  pattern: "component-driven reactive CRUD & non-invasive child overrides"
---

# 1. Mission
Ce skill gouverne l'architecture et l'implémentation des CRUD **V3** dans Solicode LMS (`Laravel + AdminLTE + gapp-ui (Alpine.js) + iziModal`), sans `ViewStateService` ni `resources/js/crud/`. Il garantit la cohabitation sans régression avec les CRUD V1 existants, la préservation intégrale des classes `Base/`, et la réutilisabilité des composants `resources/js/gapp-ui/` en vue du futur générateur **Gapp V3**.

# 2. Déclenchement & Limites
- **Quand l'activer :**
  - Migration d'un CRUD V1 vers V3 ou création d'un nouveau CRUD V3 (ex: `Nationalite` pilote, futures entités Gapp V3).
  - Évolution ou correction d'un composant de la librairie `resources/js/gapp-ui/` (`HttpClient`, `IziModalAdapter`, `Notifier`, `UrlQuerySync`, `dataGrid`, `entityFormModal`, `entityDetailModal`).
  - Adaptation d'une vue V3 dans `modules/Pkg.../resources/views/<entity>/custom/`.
- **Quand NE PAS l'activer :**
  - Maintenance d'un CRUD restant en V1 (`TableUI.js`, `FilterUI.js`, `ViewState`) ➔ Utiliser `feature-dev`.
  - Simple analyse d'impact sans modification de code ➔ Utiliser `planner-dev`.
  - Conception de schéma / migrations SQL ➔ Utiliser `domain-scaffolder`.

# 3. Entrées & Ressources à Charger
1. **Priorité 1 (Règles Inviolables) :** [.agents/rules/critical-rules.md](file:///c:/AppServer/solicode-lms/.agents/rules/critical-rules.md) et [.agents/rules/affichage-skills.md](file:///c:/AppServer/solicode-lms/.agents/rules/affichage-skills.md).
2. **Priorité 2 (Contexte Package Cible) :** `modules/Pkg[Nom]/[NomPkg]_IA_CONTEXT.md`.
3. **Priorité 3 (Skill Librairie Frontend) :** [.agents/skills/gapp-ui/SKILL.md](file:///c:/AppServer/solicode-lms/.agents/skills/gapp-ui/SKILL.md) et `resources/js/gapp-ui/`.
4. **Priorité 4 (Layout & Socle Backend) :** `resources/views/layouts/admin-v3.blade.php`, `modules/Core/Services/Traits/StatelessQueryTrait.php` et `modules/Core/Controllers/Traits/JsonCrudControllerTrait.php`.

# 4. Contraintes & Règles Inviolables
1. **Préservation stricte des classes `Base/` et routes Gapp :**
   - Ne jamais modifier `Base*Controller`, `Base*Service`, `Base*Model`, `Base*Request`, `AdminController` ou `*Route.php` générés par Gapp V1.
   - Conserver les routes normales (`<entities>.*`) et les permissions dynamiques (`CheckDynamicPermission`).
2. **Commentaire obligatoire sur chaque surcharge :**
   - Toute méthode surchargée dans `[Model]Controller.php` ou `[Model]Service.php` DOIT comporter un bloc PHPDoc expliquant clairement **pourquoi** elle surcharge la méthode `Base/` (ex: découplage de `ViewState`, contrat JSON V3) et ce qui reste hérité.
3. **Zéro `ViewState` et Zéro `resources/js/crud/` en V3 :**
   - Ne jamais appeler `$this->viewState`, `prepareDataForIndexView()`, `allQuery()` ou `window.viewState` dans le flux V3.
   - Utiliser `StatelessQueryTrait::paginateStateless()` côté Service, `JsonCrudControllerTrait` côté Contrôleur et `UrlQuerySync` côté client.
4. **Zéro CDN & Validation Humaine de `npm install` (LIGNE ROUGE) :**
   - Interdiction absolue d'utiliser des CDN externes dans `admin-v3.blade.php` ou les vues V3.
   - L'agent a l'interdiction formelle d'exécuter `npm install`. Toute nouvelle dépendance Node.js doit être confirmée et installée manuellement par le concepteur humain avant `npm run build`.
5. **Charte AdminLTE + Vues `custom/` sans nouveaux composants Blade :**
   - Respecter la charte graphique AdminLTE (`card-outline card-info`, `#17a2b8`, `iziModal`, Bootstrap 4) sans Tailwind CSS dans la V3.
   - Ne pas créer de composants Blade dédiés V3 : la réutilisabilité passe par les composants Alpine.js `resources/js/gapp-ui/` et les vues personnalisables `custom/` résolues par `ModuleViewFallbackProvider`.
6. **Règle `edit_has_many` Tout-V3 :**
   - Lorsqu'une entité parente migrée en V3 intègre un `edit_has_many` sur une entité enfant, **les deux entités (parent + enfant) doivent être migrées en V3 (`gapp-ui`)** afin d'éviter tout mélange hybride V1/V3 sur la même page.
   - Les vues `custom/_index.blade.php` de l'entité enfant doivent être paramétrables (`$isMany`, `$channel`, `$lockedFields`) pour servir à la fois à son écran autonome et à l'intégration récursive multi-niveaux dans un parent.
7. **Séparation 3-Tiers & Contrôleur Fin :**
   - Validation via `[Model]Request`, écritures via `[Model]Service`, erreurs métier via `BlException` (retournées en `422` JSON).

# 5. Procédure Pas-à-Pas
1. **Étape 1 : Service Stateless (`StatelessQueryTrait`) :** Ajouter `use StatelessQueryTrait` dans `[Model]Service.php` avec PHPDoc explicatif.
2. **Étape 2 : Surcharges Contrôleur :** Surcharger dans `[Model]Controller.php` (`index`, `create`, `edit`, `show`, `store`, `update`, `destroy`, `bulkDelete`) avec PHPDoc expliquant chaque surcharge et réponses JSON standard (`wantsJson()`).
3. **Étape 3 : Vues `custom/` AdminLTE + `gapp-ui` :** Adapter `custom/index.blade.php` (`@extends('layouts.admin-v3')`), `_index.blade.php` (`x-data="dataGrid(...)"`), `_table.blade.php`, `_fields.blade.php` (`x-data="entityFormModal(...)"` dans `iziModal`), `_show.blade.php` (`x-data="entityDetailModal(...)"` dans `iziModal`).
4. **Étape 4 : Build & Tests :** Si un nouveau package npm est requis, demander au concepteur d'exécuter `npm install <pkg>` et attendre sa confirmation ; ensuite exécuter `npm run build` et les tests PHPUnit Feature.

# 6. Gestion des Ambiguïtés & Décisions
- Si une vue V1 embarque un sous-CRUD imbriqué (`_index` V1 d'une relation `hasMany`), ne pas inclure le fragment V1 dans une vue V3 ; exposer un résumé JSON en lecture seule dans `show()`.
- En cas de doute sur une modification visuelle de la charte AdminLTE, demander validation explicite avant d'altérer la disposition existante.

# 7. Format de Sortie & Livrables
- Contrôleur enfant surchargé et documenté (`JsonCrudControllerTrait`) + Service étendu via `StatelessQueryTrait`.
- Vues `custom/` utilisant `layouts.admin-v3` et `gapp-ui`.
- Test Feature PHPUnit couvrant permissions, JSON `index`/`show`, `store`/`update` (`200`/`201`/`422`), `destroy`/`bulkDelete` et non-régression V1.

# 8. Contrôle Qualité (Checklist Binaire)
- [ ] Aucun fichier dans `Base/` ni `*Route.php` n'a été modifié ?
- [ ] Chaque méthode surchargée explique-t-elle en PHPDoc pourquoi elle surcharge ?
- [ ] Aucun appel à `ViewState` ni à `resources/js/crud/` n'est présent dans le flux V3 ?
- [ ] Aucun CDN externe n'est utilisé et `npm install` n'a jamais été exécuté par l'agent ?
- [ ] Les vues utilisent-elles `custom/` (`ModuleViewFallbackProvider`) et la charte AdminLTE + `iziModal` ?

# 9. Gestion des Erreurs Fréquentes
| Erreur Typique | Cause | Solution Immédiate |
| :--- | :--- | :--- |
| Récursion infinie dans `custom/index.blade.php` | `@extends('Pkg...::entity.index')` dans `custom/index` | Étendre directement `@extends('layouts.admin-v3')` |
| Réactivité Alpine perdue ou double titre dans `iziModal` | `x-data` placé sur `.iziModal` avant déplacement DOM | Placer `data-gapp-modal` sur `.iziModal`, pré-initialiser via `IziModalAdapter.initAll()` avant `Alpine.start()`, et placer `x-data` à l'intérieur |
| Barre bulk visible avec 0 élément sélectionné | Classe Bootstrap `.d-flex` (`!important`) écrase `x-show` | Utiliser `:class="selectedIds.length > 0 ? 'd-flex' : 'd-none'"` |
| Permission `403` inattendue | Renommage du contrôleur cassant `CheckDynamicPermission` | Conserver le nom normal `[Model]Controller` et les routes normales |

# 10. Exemples Concrets (Few-Shot)
```php
// Dans modules/PkgApprenants/Controllers/NationaliteController.php
/**
 * Surchargée pour le mode V3 (Alpine.js / gapp-ui) afin de découpler l'écran de ViewStateService
 * et de servir soit la vue custom AdminLTE V3, soit les données JSON paginées.
 */
public function index(Request $request)
{
    if ($request->wantsJson()) {
        $paginator = $this->nationaliteService->paginateStateless($request->only(['search', 'sort', 'dir', 'per_page']));
        return response()->json([...]);
    }
    return view('PkgApprenants::nationalite.index', [...]);
}
```
