# `PkgFormation` — UI & Paramétrage

- **Eager loading :** `FormateurService` (`['specialites', 'groupes']`), `ModuleService` (`['filiere', 'competences']`, tri par `reference`), `SpecialiteService` (`['formateurs']`).
- **Filtres (`FormateurService::initFieldsFilterable()`) :** ManyToMany par `specialite_id` et `groupe_id` (`generateManyToManyFilter()`).
- **Permissions :** `initPassword` pour la réinitialisation du mot de passe formateur.
- **Vues Blade :** CRUD V1 sous `resources/views/[model]/` avec extensions `custom/`.
