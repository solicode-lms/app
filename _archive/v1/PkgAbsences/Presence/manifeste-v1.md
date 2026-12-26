# Manifeste Archive V1 — `PkgAbsences::Presence`

- **Date :** 2026-12-26
- **Nature Gapp cible (`generationMode`) :** `full_crud`
- **Ticket :** `T-044`

## Fichiers archivés
- `Models/Presence.php` : casts, `getStatutAttribute()`, `generateReference()`, `__toString()`.
- `Services/PresenceService.php` & `Services/Traits/Presence/*` : moteur 4 états, actions apprenant/formateur, synchro tâches, stats widgets, filtres `statut_calcule` & plage dates.
- `Controllers/PresenceController.php` : `checkActive`, `confirmerMaPresence`, `changerStatut`.
- `resources/views/presence/custom/{_index,_table,_startup_modal}.blade.php` : tableau 3 colonnes avec appel 1-clic, modale démarrage apprenant.
- `resources/lang/fr/presence.php`.
