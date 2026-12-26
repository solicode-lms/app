# `PkgApprentissage` — UI & Paramétrage ActiveUI (`V3`)

## 1. Vues `custom/` ActiveUI (`0` Bootstrap / `0` jQuery)
- **`realisationModule/custom/_table.blade.php` :** carte module avec `lecture_pedagogique`, surlignage `--aui-status-danger-soft` si `bareme_non_evalue_cache > 0`, `<x-ui.progression-segments />`, rythme, note originale + note `/40` + `%`, et bouton drill-down vers la compétence ou micro-compétence unique.
- **`realisationCompetence/custom/_table.blade.php` & `realisationMicroCompetence/custom/_table.blade.php` :** cartes compétence/autoformation, lien livrable, barre multi-segments `<x-ui.progression-segments />` et note/barème.
- **`realisationUa/custom/_table.blade.php` & `realisationChapitre/custom/_table.blade.php` :** états colorés, `<x-ui.progression-segments />`, note EFM + note CC, liens chapitres.
- **`realisationUaProjet/custom/` & `realisationUaPrototype/custom/` (`_table` + `_fields`) :** contexte UA/tâche/chapitres/livrables, score QCM, proposition de note Projet depuis Prototype, saisie de note bornée (`step="0.25"`, `min="0"`, `max=bareme`, rôles `formateur`/`evaluateur`/`admin`/`root`).

## 2. Contrôleur `RealisationModuleController` & Sécurité
- `index()`, `show()`, `exportCanevas()` (`@DynamicPermissionIgnore`) et `export('csv'|'xlsx')` lisent les filtres stateless (`filters[...]`, query string ou `UserModelFilterService`) avec `actif = 1` et isolation stricte `apprenant_id` (`403` si accès tiers).
- Les sélecteurs relationnels lourds (`realisationTaches`, `realisationUas`, `reponseQcms`) ne sont pas préchargés en masse sur les index des sous-CRUDs embarqués (`<= 76 MB` sous `128M`).
