# Manifeste Archive V1 — `PkgEvaluateurs::EvaluationRealisationTache`

- **Date :** 2026-12-26
- **Nature Gapp cible (`generationMode`) :** `embedded_crud`
- **Ticket :** `T-047`

## Fichiers archivés
- `Models/EvaluationRealisationTache.php` : `getMaxNote()`, `generateReference()`.
- `Services/EvaluationRealisationTacheService.php` : `$index_with_relations`, `afterUpdateRules()` (moyenne `RealisationTache` + transition état `EvaluationRealisationProjet`), `defaultSort()` par `taches.ordre`.
- `views/custom/_index.blade.php`, `views/custom/fields/nombre_livrables.blade.php`, `views/custom/fields/note.blade.php`, `views/custom/fields/realisationTache.blade.php`, `views/custom/forms/note.blade.php`.
- `lang/evaluationRealisationTache.php` : libellés FR.
