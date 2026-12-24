# Manifeste d'Archive V1 : `PkgRealisationProjets / LivrablesRealisation`

- **Date d'archivage :** `2026-12-23 15:43`
- **Entité cible :** `modules/PkgRealisationProjets/Models/LivrablesRealisation.php`
- **Archive :** `_archive/v1/PkgRealisationProjets/LivrablesRealisation/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Validation :**
  - `Models/LivrablesRealisation.php` (`$with = ['livrable']`, `isGithubLink()`, `getGithubDevUrl()`, commentaire `generateReference()`).
  - `Services/LivrablesRealisationService.php` (`protected array $index_with_relations = ['realisationProjet']`).
  - `App/Requests/LivrablesRealisationRequest.php` (`rules()` avec `'lien' => 'required|url'` sans `string|max:255`).
- **Traductions sans lock V1 :**
  - `resources/lang/fr/livrablesRealisation.php` (libellés français : `singular`, `plural`, `titre`, `description`, `lien`, `livrable_id`).
- **Vues `custom/` & commentaires spécifiques :**
  - `resources/views/livrablesRealisation/custom/_table.blade.php` (commentaire `{{-- //TODO : gapp : ajouter l'affichage de cmps partype : type Lien --}}` + `@extends`).
- **Fichiers `Base/` et vues de base intacts exclus :**
  - `BaseLivrablesRealisation*`, `LivrablesRealisationRoute.php`, `LivrablesRealisationController.php` (vide), `LivrablesRealisationExport/Import/Seeder` (vides), vues de base et autres vues `custom/*.blade.php` (simples `@extends` d'une ligne).
  - L'historique Git des fichiers `Base/` et vues de base contient uniquement des régénérations Gapp globales.

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Modèle & Requêtes :**
  - Reporter `$with = ['livrable']`, `isGithubLink()` et `getGithubDevUrl()` dans `Models/LivrablesRealisation.php`.
  - Reporter la règle `'lien' => 'required|url'` dans `App/Requests/LivrablesRealisationRequest.php` si elle diffère du `Base` V3.
- **Service & Cohabitation V1/V3 :**
  - Reporter `$index_with_relations = ['realisationProjet']` (et `livrable` si besoin) dans `Services/LivrablesRealisationService.php`.
  - Vérifier la compatibilité avec le parent `RealisationProjet` encore en V1 (onglet `EditHasMany` dans `realisationProjet/_edit.blade.php` et champ `realisationProjet/custom/fields/livrablesRealisations.blade.php`) : activer `use V1CompatibilityTrait;` dans `LivrablesRealisationService.php`.
- **Filtres & Scope :**
  - Conserver les filtres stateless sur `livrable_id` (`PkgCreationProjet::livrable`) et `realisation_projet_id` (`PkgRealisationProjets::realisationProjet`).
- **Traductions & Vues `custom/` :**
  - Restaurer les libellés français personnalisés de `resources/lang/fr/livrablesRealisation.php` après la régénération `-i`.
  - Vérifier le rendu du champ `lien` dans `_table.blade.php` / `custom/_table.blade.php` (note V1 : `type Lien`).