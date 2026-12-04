---
name: gapp-ui
description: Conçoit, étend et dépanne la librairie frontend réactive Alpine.js gapp-ui (resources/js/gapp-ui/) utilisée par dev_v3 : composants dataGrid, entityFormModal, entityDetailModal, pile iziModal multi-niveaux et adaptateurs RichText, Select2 et DateTime.
version: 1.0.0
inspiration:
  source: "anthropic/claude-plugins-official"
  plugin: "feature-dev"
  pattern: "modular reactive component library & event-bus isolation"
---

# 1. Mission
Ce skill gouverne l'architecture, le développement et la maintenance de la librairie frontend **`gapp-ui`** (`resources/js/gapp-ui/`), conçue pour les CRUD V3 de Solicode LMS (Alpine.js + `iziModal` + AdminLTE) et comme socle client du futur générateur **Gapp V3**. Il garantit la généricité, la réutilisabilité sans duplication et le support natif des relations imbriquées (`edit_has_many` récursif à N niveaux).

# 2. Déclenchement & Limites
- **Quand l'activer :**
  - Ajout d'une capacité générique à `dataGrid`, `entityFormModal` ou `entityDetailModal`.
  - Ajout ou correction d'un adaptateur UI (`IziModalAdapter`, `RichTextAdapter`, `Select2Adapter`, `DateTimeAdapter`, `HttpClient`, `Notifier`, `UrlQuerySync`).
  - Débogage d'un problème de portée Alpine, de pile `iziModal`, de synchronisation `Select2`/`Summernote`/`Flatpickr` ou de canaux d'événements `hasMany`.
  - En binôme avec `dev_v3` lors de la migration d'une entité complexe vers V3.
- **Quand NE PAS l'activer :**
  - Maintenance de l'ancien framework V1 (`resources/js/crud/`) ➔ Utiliser `feature-dev`.
  - Logique métier PHP uniquement (Services, Migrations, Policies) ➔ Utiliser `dev_v3` ou `domain-scaffolder`.

# 3. Entrées & Ressources à Charger
1. **Priorité 1 (Règles Inviolables) :** [.agents/rules/critical-rules.md](file:///c:/AppServer/solicode-lms/.agents/rules/critical-rules.md) (Zéro CDN, `npm install` exclusivement humain).
2. **Priorité 2 (Skill Compagnon) :** [.agents/skills/dev_v3/SKILL.md](file:///c:/AppServer/solicode-lms/.agents/skills/dev_v3/SKILL.md).
3. **Priorité 3 (Code Source `gapp-ui`) :**
   - Core : `resources/js/gapp-ui/core/` (`HttpClient.js`, `IziModalAdapter.js`, `Notifier.js`, `UrlQuerySync.js`, `RichTextAdapter.js`, `Select2Adapter.js`, `DateTimeAdapter.js`).
   - Composants Alpine : `resources/js/gapp-ui/alpine/` (`dataGrid.js`, `entityFormModal.js`, `entityDetailModal.js`).
   - Bootstrap : `resources/js/gapp-ui/registerAlpineCrud.js` et `resources/js/admin-v3.js`.

# 4. Contraintes & Règles Inviolables
1. **Isolation Totale de V1 & Store Contexte Alpine :** Ne jamais importer ni référencer `resources/js/crud/`, `window.viewState`, `window.contextState`, `window.sessionState` ou `window.crudModalManagersConfig`. Le contexte utilisateur minimal (`#gapp-ui-context` injecté par `layouts/admin-v3.blade.php`) est exposé via `Alpine.store('context')` (`$store.context.annee_formation`, `$store.context.user_role`, `$store.context.formateur_id`, etc.).
2. **Zéro CDN & Validation Humaine `npm install` :** Toutes les dépendances (`alpinejs`, `izimodal`, `sweetalert2`, `flatpickr`, `select2`, `summernote`) doivent être locales (`node_modules` / `public/vendor`). Interdiction d'exécuter `npm install`.
3. **Protocole de Canaux Isolés (`channel`) pour Récursivité N-Niveaux :**
   - Chaque triplet (`dataGrid`, `entityFormModal`, `entityDetailModal`) communique via un `channel` explicite (défaut : `config.channel || config.entity`, ex: `'categorie'`, `'categorie.articles'`, `'categorie.articles.commentaires'`).
   - Événements standard sur `window` : `gapp:open-create`, `gapp:open-edit`, `gapp:open-show`, `gapp:open-bulk-edit`, `gapp:scope-changed`, `gapp:saved`, `gapp:deleted`.
4. **Règle d'Or `iziModal` + Alpine :**
   - Placer `data-gapp-modal` sur `.iziModal` (sans `x-data`) et `x-data` à l'intérieur.
   - `IziModalAdapter.initAll()` DOIT tourner avant `Alpine.start()` et incrémenter le `z-index` (`1050 + depth * 10`, overlay `1049 + depth * 10`) pour permettre un empilement continu à N niveaux.
5. **Compatibilité Bootstrap 4 :** Ne pas combiner `.d-flex` statique avec `x-show` (Bootstrap `.d-flex` utilise `!important`) ; utiliser `:class="condition ? 'd-flex' : 'd-none'"`.

# 5. Procédure Pas-à-Pas
1. **Étape 1 : Identifier le besoin générique** (`core/*` adaptateur ou `alpine/*` composant) afin qu'il reste agnostique de toute entité métier.
2. **Étape 2 : Respecter le cycle de vie des adaptateurs** (`init()` pour lier les plugins jQuery/JS → `syncFromForm()` sur `resetForm()`/`openEdit()` → `syncErrors()` sur `422`).
3. **Étape 3 : Préserver la rétrocompatibilité** des configurations existantes (où `channel` peut être omis et retombe sur `entity`).
4. **Étape 4 : Compiler et tester** via `npm run build` et les tests PHPUnit Feature / non-régression (`NationaliteV3CrudTest`, etc.).

# 6. Gestion des Ambiguïtés & Décisions
- Si un nouveau widget de champ nécessite un package npm absent de `package.json`, s'arrêter et demander au concepteur d'exécuter `npm install <pkg>`.
- Si un composant `hasMany` partage la même entité qu'un écran autonome, lui attribuer un `channel` distinct (ex: `'categorie.articles'`) pour éviter toute collision d'IDs DOM et de rafraîchissements.

# 7. Format de Sortie & Livrables
- Modules ES6 propres et documentés dans `resources/js/gapp-ui/core/` ou `resources/js/gapp-ui/alpine/`.
- Enregistrement dans `registerAlpineCrud.js` et compilation Vite vérifiée (`npm run build`).

# 8. Contrôle Qualité (Checklist Binaire)
- [ ] Les composants `gapp-ui` restent-ils 100 % génériques (zéro nom d'entité codé en dur) ?
- [ ] Les canaux (`channel`) isolent-ils correctement les grilles/modales imbriquées à N niveaux ?
- [ ] `IziModalAdapter.initAll()` s'exécute-t-il avant `Alpine.start()` avec gestion dynamique du `z-index` ?
- [ ] `npm run build` passe-t-il sans erreur après les modifications ?

# 9. Gestion des Erreurs Fréquentes
| Erreur Typique | Cause | Solution Immédiate |
| :--- | :--- | :--- |
| Double en-tête `.iziModal-header` | `x-data` posé sur `.iziModal` avant init | Déplacer `x-data` à l'intérieur et pré-initialiser via `data-gapp-modal` |
| Modale enfant cachée derrière le parent | `z-index` fixe à `1050` sur toutes les modales | Utiliser le calcul dynamique `1050 + depth * 10` dans `IziModalAdapter` |
| Select2 / Flatpickr ne reflète pas `openEdit` | Plugin non resynchronisé après hydratation `form` | Appeler `Select2Adapter.syncFromForm()` et `DateTimeAdapter.syncFromForm()` dans `resetForm()` |

# 10. Exemples Concrets (Few-Shot)
```html
<!-- Parent Niveau 1 -->
<div x-data='entityFormModal({
    entity: "categorie",
    channel: "categorie",
    editHasMany: true,
    afterCreateAction: "edit",
    hasMany: [{ channel: "categorie.articles", foreignKey: "categorie_id" }],
    urls: { ... }
})'>
    <!-- Onglet enfant Niveau 2 récursif -->
    @include('PkgBlog::article._index', [
        'isMany' => true,
        'channel' => 'categorie.articles',
        'lockedFields' => ['categorie_id'],
    ])
</div>
```
