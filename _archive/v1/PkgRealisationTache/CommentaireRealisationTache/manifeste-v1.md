# Manifeste d'Archive V1 : `PkgRealisationTache / CommentaireRealisationTache`

- **Date d'archivage :** `2026-12-25 18:35`
- **Entité cible :** `modules/PkgRealisationTache/Models/CommentaireRealisationTache.php`
- **Archive :** `_archive/v1/PkgRealisationTache/CommentaireRealisationTache/`

## 1. Fichiers Custom & Modifiés Archivés (V1)
- **Backend enfant & Traits :**
  - `Models/CommentaireRealisationTache.php`, `Services/CommentaireRealisationTacheService.php`, `Controllers/CommentaireRealisationTacheController.php`, `App/Requests/`, `App/Exports/`, `App/Imports/`, `Database/Seeders/` : coquilles vides sans logique métier.
- **Vues `custom/` & traductions :**
  - `resources/lang/fr/commentaireRealisationTache.php` (sans lock V1, contient les traductions françaises personnalisées : `'singular' => 'Commentaire'`, `'dateCommentaire' => 'Date du commentaire'`, `'realisation_tache_id' => 'Réalisation de la tâche'`, etc.).
  - Toutes les vues `resources/views/commentaireRealisationTache/custom/*.blade.php` sont des `@extends` vides de 1 ligne.
- **Fichiers normalement verrouillés ayant été modifiés sans lock V1 :**
  - Aucun (`Base*`, `Routes/CommentaireRealisationTacheRoute.php` et vues de base V1 intacts).

## 2. Spécifications Métier à Adapter en V3 par `agent-solicode-lms`
- **Mode cible :** `business_only` (`gapp delete:crud CommentaireRealisationTache . --keep-model`).
- **Fichiers conservés :** `Models/CommentaireRealisationTache.php`, `Models/Base/BaseCommentaireRealisationTache.php`, `Services/CommentaireRealisationTacheService.php`, `Services/Base/BaseCommentaireRealisationTacheService.php`, `Database/Seeders/CommentaireRealisationTacheSeeder.php`, `Database/Seeders/Base/BaseCommentaireRealisationTacheSeeder.php`.
- **Lang :** Si `resources/lang/fr/commentaireRealisationTache.php` est supprimé ou nécessaire, restaurer les libellés depuis `_archive/v1/PkgRealisationTache/CommentaireRealisationTache/resources/lang/fr/commentaireRealisationTache.php`.
- **Contrôle Parent `RealisationTache` :** `realisation_taches_hasMany_commentaire_realisation_taches_realisation_tache_id_editHasMany = 0` vérifié dans `RealisationTache.json`.
