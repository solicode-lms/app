# Issue Gapp : Séparation Base Générée / Surcharges Service & Filtres Dynamiques V3

- **Statut :** open
- **Date et heure :** 2026-12-05 14:26
- **Issue précédente clôturée :** [1.issue-gapp-2026-12-05-14h26.md](../../issues/issues-closed/PkgBlog/1.issue-gapp-2026-12-05-14h26.md)

Ce document indique à **Gapp** les ajustements à appliquer après la clôture de la migration V1 vers V3.
Aucun code source n'est copié ici : chaque fichier cité sert directement de référence.

---

## 1. Convention de Version & Lock Gapp (`Gapp v3`)

- Les fichiers générés par Gapp portent le verrou `// Gapp v3` (PHP) et `{{-- Gapp v3 --}}` (Blade).
- Les classes enfants réservées aux règles métier du développeur restent sans verrou.
- Dans `modules/PkgBlog`, `Article` sert d'exemple pour la séparation entre `Base/` généré et classe enfant surchargée.

---

## 2. Fichiers Supprimés ou Obsolètes

- Aucun nouveau fichier supprimé dans cette itération.
- Les 8 vues autonomes V1 par entité (`create`, `edit`, `show`, `_edit` et leurs 4 équivalents `custom/`) restent supprimées (voir [1.issue-gapp-2026-12-05-14h26.md](../../issues/issues-closed/PkgBlog/1.issue-gapp-2026-12-05-14h26.md)).

---

## 3. Séparation `Base[Model]Service` Générique vs Surcharges Enfant

### 3.1. Service Généré avec Lock (`// Gapp v3`)
- [BaseArticleService.php](./Services/Base/BaseArticleService.php) doit rester générique : il déclare uniquement les propriétés du modèle, la configuration inline et le constructeur, sans filtres ni statistiques spécifiques en dur.

### 3.2. Service Enfant Sans Lock (Surcharges Développeur)
- [ArticleService.php](./Services/ArticleService.php) surcharge `initFieldsFilterable()` (filtres par Catégorie, Tag et statut de publication) et `getIndexStats()` (total, publiés, brouillons, répartition par Catégorie et par Tag).
- Le générateur Gapp doit laisser les classes enfants `[Model]Service.php` intactes lors d'une régénération.

---

## 4. Socle Core V3 (`CrudController` & Extraction des Filtres)

- [CrudController.php](../Core/Controllers/Base/CrudController.php) (`// Gapp v3`) extrait automatiquement dans `extractIndexFilters()` les paramètres de requête déclarés dans `$this->service->getFieldsFilterable()`, en plus de `$this->filterableFields`.
- Conséquence pour le générateur sur [BaseArticleController.php](./Controllers/Base/BaseArticleController.php) (`// Gapp v3`) : il n'est pas nécessaire d'y lister manuellement chaque filtre ajouté dans [ArticleService.php](./Services/ArticleService.php).
- La vue [_index.blade.php](./resources/views/article/_index.blade.php) (`{{-- Gapp v3 --}}`) consomme directement ces filtres et statistiques exposés par le contrôleur.

---

## 5. Tests de Référence

- Suite de validation V3 (filtres `categorie_id`, `tag_id`, `est_publie` et statistiques métier) : [CategorieAndArticleV3Test.php](../../tests/Feature/PkgBlog/CategorieAndArticleV3Test.php).
