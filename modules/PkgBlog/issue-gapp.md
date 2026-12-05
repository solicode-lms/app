# Issue Gapp : Clé `filterField` des Boutons Statistiques V3

- **Statut :** open
- **Date et heure :** 2026-12-05 17:05
- **Issue précédente :** [1.issue-gapp-2026-12-05-14h26.md](./issues_closed/1.issue-gapp-2026-12-05-14h26.md)

## Problème à corriger dans le générateur Gapp

- **Bogue :** dans [BaseFormateurService.php](../PkgFormation/Services/Base/BaseFormateurService.php), `getIndexStats()` générait `'filterField' => 'specialites'` (nom de relation) au lieu de `'specialite_id'` (`foreign_key` de [BaseFormateur.php](../PkgFormation/Models/Base/BaseFormateur.php)).
- **Effet :** le clic sur un bouton statistique envoyait `?specialites=...` et ne filtrait pas la liste via [CrudController.php](../Core/Controllers/Base/CrudController.php).
- **Correction attendue :** pour toute statistique générée sur relation `ManyToMany` ou `ManyToOne`, émettre `foreign_key` (`specialite_id`, `categorie_id`, etc.) dans `filterField`.
- **Marqueur :** la correction manuelle dans [BaseFormateurService.php](../PkgFormation/Services/Base/BaseFormateurService.php) (`// Gapp v3`) porte `// TODO - Gapp`.
- **Test de validation :** [FormateurStatFilterTest.php](../../tests/Feature/PkgFormation/Formateur/FormateurStatFilterTest.php).
