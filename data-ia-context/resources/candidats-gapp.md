# Candidats à Généralisation dans Gapp

Liste des mécanismes récurrents encore hors-cadre, à intégrer progressivement dans les cadres officiels Gapp :

- **Routes personnalisées (`*.custom.php`) :** Déclaration standardisée d'actions hors CRUD sans conflit de priorité (`routes-custom.md`).
- **Polling & Jobs (`JobManager` + `Observer`) :** Suivi asynchrone des traitements en cascade (`job-manager-polling.md`).
- **Services transverses sans table BDD :** Patron autonome résolu via `app(Service::class)` (`services-transverses-sans-table.md`).
- **Prototype Gapp V3 (`PkgBlog`) :** Évolutions en cours de généralisation dans `modules/PkgBlog/issue-gapp.md`.
