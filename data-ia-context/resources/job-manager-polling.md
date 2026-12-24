# Mécanisme Transverse : Opérations Longues (`JobManager` & Polling)

Utilisé hors cadre CRUD standard pour les calculs lourds en cascade (`PkgApprentissage`, `PkgQcm`, traitements en lot).

- **Déclenchement :** Exclusivement via Eloquent Observer (`updated` / `created`) créant un token avec `JobManager::initJob(...)`.
- **Exécution :** Méthode `*ObserverJob($id, $token)` dans le Service (`initProgress`, `setLabel`, `tick`, `finish`).
- **Anti-boucle :** Utiliser `withoutEvents(...)` si le Job doit modifier l'entité source.
- **Polling Frontend :** Retourne `{ "traitement_token": "..." }` puis interroge `/admin/traitement/start` et `/admin/traitement/status/{token}`.
