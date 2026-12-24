# `PkgApprenants` — UI, Filtres & Paramétrage

- **Filtres (`BaseApprenantService::initFieldsFilterable()`) :** `groupe_id` (ManyToMany + détection `ViewState`), `filiere_id`, `annee_formation_id`, `NiveauxScolaire`, `Nationalite`, booléen `actif`.
- **Eager loading :** `$index_with_relations = ['groupes']`.
- **Sources de données widgets (`ApprenantServiceWidgets`) :** `apprenantSansTacheEnCours`, `apprenantAvecTacheEnCours`, `apprenantAvecTacheAFaire`, `apprenantSansTacheAFaire`, `apprenantSansTacheTerminee7Jours`.
- **Vues Blade :** CRUD V1 sous `resources/views/apprenant/` et `groupe/` avec surcharges dans `custom/`.
