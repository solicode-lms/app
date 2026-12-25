# Manifeste d'Archive V1 : `PkgRealisationTache / WorkflowTache`

- **Date d'archivage :** `2026-12-25 18:35`
- **Entité cible :** `modules/PkgRealisationTache/Models/WorkflowTache.php`
- **Archive :** `_archive/v1/PkgRealisationTache/WorkflowTache/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Traits :**
  - `Models/WorkflowTache.php` (`$with = ['sysColor']`, `generateReference()` retournant `$this->code`).
  - `Services/WorkflowTacheService.php` (`$index_with_relations = ['sysColor']`, `getOrCreateWorkflowRevision()`, `resyncEtatsFormateurs()`, `resyncEtatsPourWorkflow()`, `updateEtatsPourWorkflow()`, `detachEtatsPourWorkflow()`, `syncEtatExistante()`, `createEtatFromWorkflow()`, utilisés notamment par `Observers/WorkflowTacheObserver.php`).
  - `Controllers/WorkflowTacheController.php` (méthode custom `resyncEtatsFormateurs(Request $request)` avec `@DynamicPermissionIgnore` et `$this->authorizeAction('create')`).
- **Vues `custom/` & traductions :**
  - `resources/lang/fr/workflowTache.php` (sans lock V1, libellés personnalisés : `'singular' => 'État de Tâche | Solicode'`, `'plural' => 'État des Tâches | Solicode'`, `'ordre' => '#'`, `'is_editable_only_by_formateur' => 'Modifiable uniquement par le formateur'`).
  - `resources/lang/fr/PkgRealisationTache.php` (copie de référence package).
- **Fichiers normalement verrouillés ayant été modifiés (avec lock V1 conservé) :**
  - `Routes/WorkflowTacheRoute.php` : ajout manuel de `Route::get('workflowTaches/resyncEtatsFormateurs', [WorkflowTacheController::class, 'resyncEtatsFormateurs'])->name('workflowTaches.resyncEtatsFormateurs');` dans le groupe `auth` + `/admin/PkgRealisationTache`.
  - `resources/views/workflowTache/_index.blade.php` : ajout manuel dans la barre d'actions (`@can("create-workflowTache")`) du bouton `<a href="{{ route('workflowTaches.resyncEtatsFormateurs') }}" ...><i class="fas fa-sync-alt"></i></a>` (*Synchroniser les états des formateurs*).

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Mode cible :** `full_crud` (`EditHasMany` vers `EtatRealisationTache`, déjà V3).
- **Routes custom (`Routes/WorkflowTacheRoute.custom.php`) :**
  - Déplacer impérativement `Route::get('workflowTaches/resyncEtatsFormateurs', ...)->name('workflowTaches.resyncEtatsFormateurs')` dans `WorkflowTacheRoute.custom.php` (car `Routes/WorkflowTacheRoute.php` est désormais verrouillé `// Gapp v3` et écrasé par Gapp).
- **Controller & Service :**
  - Conserver/adapter `resyncEtatsFormateurs()` dans `WorkflowTacheController.php` (vérifier `$this->authorizeAction('create')` vs méthodes `CrudController` V3).
  - Porter `WorkflowTacheService.php` sur `Base3Service` (`$index_with_relations` + méthodes de synchronisation utilisées par `WorkflowTacheObserver.php`).
  - Vérifier la conservation de `$with` et `generateReference()` dans `Models/WorkflowTache.php`.
- **Vue `custom/_index.blade.php` :**
  - Porter le bouton toolbar `workflowTaches.resyncEtatsFormateurs` (`@can("create-workflowTache")`, `<i class="fas fa-sync-alt"></i>`, titre *"Synchroniser les états des formateurs"*) via les slots/sections de `custom/_index.blade.php` V3.
- **Traductions :** Restaurer `resources/lang/fr/workflowTache.php` si `make:crud -i` a réinitialisé les libellés.
