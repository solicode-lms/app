# Contexte IA du Module : PkgAbsences

## 1. Responsabilité Métier
Le package **PkgAbsences** gère le cycle complet de planification des séances et de suivi des présences/absences des apprenants à Solicode (sans table d'états en base de données) :
1. **Planification des Séances (`EmploiTemp`, `SeancePlanning`) :** Gestion des emplois du temps par formateur sur une période (`date_debut` ➔ `date_fin`, par défaut jusqu'au `31/07` de l'année de formation en cours), clonage en état inactif (`est_actif = false`) sans altérer l'emploi actif courant, et clôture automatique de l'ancien emploi actif (`date_fin = veille`, `est_actif = false`) lorsqu'un nouvel emploi devient actif. Les séances planning (`S1`, `S2`, `S3` de `SeanceService`) ne sont plus générées en masse mais créées à la demande.
2. **Lancement des Séances de Formation (`SeanceFormation`) :** Au démarrage ou en cours de séance (`S1`, `S2`, `S3`), le formateur confirme uniquement la `SeancePlanning` du créneau courant — ou la crée à la volée pour le groupe concerné si elle n'existe pas encore (déclenchant si besoin l'auto-création de l'emploi du temps jusqu'au `31/07` avec cette seule séance), puis initialisation automatique de la feuille de présence.
3. **Émargement & Suivi des Présences (`Presence`) :** Confirmation obligatoire de présence par chaque apprenant au démarrage et à chaque changement de séance (`S1`, `S2`, `S3`), validation unitaire ou en lot par le formateur, croisement d'activité pédagogique (`HistoriqueRealisationTacheService`) et clôture de séance.
4. **Moteur à 4 États Calculés (Sans Table BDD) :** Calcul dynamique des états `EN_ATTENTE`, `A_VERIFIER`, `PRESENT` et `ABSENT` à partir de `confirme_apprenant_at`, `est_present` et `seanceFormation->est_cloturee`.

---

## 2. Modèles & Relations Principales

### `EmploiTemp` (Table : `emploi_temps`)
- **Hérite de :** `BaseEmploiTemp`
- **Champs clés :** `titre`, `date_debut`, `date_fin`, `formateur_id`, `annee_formation_id`, `remarque`, `est_actif`, `reference`.
- **Relations :**
  - `formateur` : `belongsTo(Formateur::class, 'formateur_id')` *(PkgFormation)*.
  - `anneeFormation` : `belongsTo(AnneeFormation::class, 'annee_formation_id')` *(PkgFormation)*.
  - `seancePlannings` : `hasMany(SeancePlanning::class, 'emploi_temps_id')` *(alias de `emploiTempsIdSeancePlannings()` dans `BaseEmploiTemp`)*.
- **Méthodes Clés :**
  - `generateReference()` : format `ET-F{formateur_id}-{Ymd}-{Ymd}-{RAND4}`.

### `SeancePlanning` (Table : `seance_plannings`)
- **Hérite de :** `BaseSeancePlanning`
- **Champs clés :** `emploi_temps_id`, `groupe_id`, `jour_semaine` (`1..7`), `code_seance` (`S1`/`S2`/`S3`), `est_confirmee`, `remarque`, `reference`.
- **Contrainte d'unicité :** `['emploi_temps_id', 'jour_semaine', 'code_seance', 'groupe_id']`.
- **Relations :**
  - `emploiTemps` : `belongsTo(EmploiTemp::class, 'emploi_temps_id')`.
  - `groupe` : `belongsTo(Groupe::class, 'groupe_id')` *(PkgApprenants)*.
  - `seanceFormations` : `hasMany(SeanceFormation::class, 'seance_planning_id')`.
- **Accesseurs & Méthodes Clés :**
  - `getFormateurAttribute()` : délègue en 3NF à `$this->emploiTemps?->formateur`.
  - `getJourSemaineLabelAttribute()` : libellé français via `SeancePlanning::JOURS_SEMAINE`.
  - `generateReference()` : format `SP-ET{emploi_temps_id}-G{groupe_id}-J{jour_semaine}-{code_seance}`.

### `SeanceFormation` (Table : `seance_formations`)
- **Hérite de :** `BaseSeanceFormation`
- **Champs clés :** `seance_planning_id` (`onDelete('restrict')`), `date_seance`, `remarque`, `est_cloturee`, `forcer_confirmation_apprenant`, `reference`. *(3NF stricte : ne répète ni `formateur_id`, ni `groupe_id`, ni `code_seance` ; la contrainte `restrict` + `beforeDeleteRules()` interdit de supprimer un `EmploiTemp` ou une `SeancePlanning` tant que des `SeanceFormation` y sont rattachées.)*
- **Contrainte d'unicité :** `['seance_planning_id', 'date_seance']`.
- **Relations :**
  - `seancePlanning` : `belongsTo(SeancePlanning::class, 'seance_planning_id')`.
  - `presences` : `hasMany(Presence::class, 'seance_formation_id')`.
- **Accesseurs 3NF & Méthodes Clés :**
  - `getFormateurAttribute()`, `getGroupeAttribute()`, `getCodeSeanceAttribute()` : délégués à `seancePlanning`.
  - `generateReference()` : format `SF-SP{seance_planning_id}-{Ymd}`.

### `Presence` (Table : `presences`)
- **Hérite de :** `BasePresence`
- **Champs clés :** `seance_formation_id`, `apprenant_id`, `confirme_apprenant_at`, `est_present` (`null` / `true` / `false`), `remarque`, `reference`.
- **Contrainte d'unicité :** `['seance_formation_id', 'apprenant_id']`.
- **Relations :**
  - `seanceFormation` : `belongsTo(SeanceFormation::class, 'seance_formation_id')`.
  - `presenceTacheAbsences` : `hasMany(PresenceTacheAbsence::class, 'presence_id')` *(traçabilité des tâches passées en `ABSENT` lors d'une absence séance)*.
  - `apprenant` : `belongsTo(Apprenant::class, 'apprenant_id')` *(PkgApprenants)*.
- **Accesseurs & Méthodes Clés :**
  - `getStatutAttribute()` : délègue à `PresenceService::getStatut($this)`.
  - `generateReference()` : format `PR-SF{seance_formation_id}-A{apprenant_id}`.

---

## 3. Services & Logique Métier

### `EmploiTempService` (`Modules\PkgAbsences\Services\EmploiTempService`)
- **Architecture par Traits Spécialisés (< 300 lignes) :**
  - `EmploiTempActionsTrait` : `cloturerAutresEmploisActifs()`, `ensureEmploiTempPourFormateurEtDate()`, `clonerEmploiTemp()`, `activerEmploiTemp()`.
  - `EmploiTempFilterTrait` : cloisonnement par `formateur_id` connecté (hors `admin` / `root`), filtres `etat_actif` (`actif` / `inactif`), `gestion_auto` (`active` / `manuelle`), `Formateurs` (admin/root) et `Années de formation` (`> 1`).
- **Relations Eager-Loadées & Tri :** `['formateur', 'anneeFormation', 'seancePlannings.groupe']` ; `defaultSort()` par `est_actif DESC, date_debut DESC, id DESC`.
- **Paramètre Service `gestion_automatique_absence` :** `$defaultGestionAutomatiqueAbsence = true` (`getDefaultGestionAutomatiqueAbsence()` / `setDefaultGestionAutomatiqueAbsence()` / `estGestionAutomatiqueActive()`, colonne `nullable()` en BDD).
- **Hooks & Méthodes Clés :**
  - `getDateFinAnneeFormation($dateReference)` : calcule le `31/07` de l'année de formation en cours.
  - `dataCalcul($data)` : pré-remplit `formateur_id`, `annee_formation_id`, `date_debut` (jour courant), `date_fin` (`31/07`), `titre` et `gestion_automatique_absence` (défaut du Service).
  - `beforeCreateRules(&$data)` / `beforeUpdateRules(&$data, $id)` : valident `date_debut <= date_fin` (`BlException`).
  - `afterCreateRules($emploiTemp)` / `afterUpdateRules($emploiTemp, $id)` : si `$emploiTemp->est_actif` est `true`, clôturent les anciens emplois actifs via `cloturerAutresEmploisActifs()` puis déclenchent `synchroniserSeancesAutomatiques()` si `estGestionAutomatiqueActive()` est `true`.
  - `ensureEmploiTempPourFormateurEtDate($formateurId, $date)` : retourne ou crée automatiquement un emploi du temps actif jusqu'au `31/07`.
  - `clonerEmploiTemp($emploiTempId, $dateDebut)` : duplique l'emploi du temps en état inactif (`est_actif = false`, `date_fin = 31/07`) avec copie de ses `SeancePlanning` (`est_confirmee = true`).

### `SeancePlanningService` (`Modules\PkgAbsences\Services\SeancePlanningService`)
- **Relations Eager-Loadées :** `['emploiTemps.formateur', 'groupe']`.
- **Cloisonnement :** `allQuery()` restreint aux séances planifiées du formateur connecté.
- **Méthodes Clés :**
  - `findOrCreatePlanning(...)` : création idempotente d'un créneau hebdomadaire.
  - `getPlanningsAConfirmerPourFormateur($formateurId, $now, $forceCodeSeance)` : détecte (en lecture pure, sans auto-création) les créneaux du jour correspondant à la séance active (`SeanceService::getCurrentSeance()`) sans `SeanceFormation` lancée.
  - `getEtatConfirmationCourante($formateurId, $now, $forceCodeSeance)` : retourne le mode (`confirm`, `create` ou `null`) pour le créneau courant.
  - `creerEtConfirmerSeanceCourante($formateurId, $groupeId, ...)` : crée si besoin l'emploi du temps (`31/07`), crée uniquement la `SeancePlanning` du créneau courant, la confirme et lance la `SeanceFormation`.
  - `confirmerEtCreerSeanceFormation($seancePlanningId, ...)` : confirme la `SeancePlanning` et crée la `SeanceFormation` associée.

### `SeanceFormationService` (`Modules\PkgAbsences\Services\SeanceFormationService`)
- **Architecture par Traits Spécialisés :**
  - `SeanceFormationActionsTrait` : `estSeanceEnCours()`, `estSeancePassee()`, `forcerConfirmationApprenant()`, `cloturerSeance()`, `reouvrirSeance()`.
  - `SeanceFormationAutoTrait` : `estEligibleClotureAutomatique()`, `cloturerSeancesAutomatiquesDepassees()`, `cloturerSeancesAutomatiquesPrecedentes()`, `creerSeancesAutomatiquesPourCreneauCourant()`, `synchroniserSeancesAutomatiques()` (clôture auto des séances créées auto ou manuellement pendant leur créneau, protection stricte des anciennes séances créées rétroactivement).
  - `SeanceFormationFilterTrait` : filtres `Date` (`date_seance`), `Période` (`DateRange` unifié `date_debut` / `date_fin` avec raccourcis rapides dans `filter-field.blade.php` + JS anti-conflit dans `seanceFormation/custom/_index.blade.php`), `Créneau (S1/S2/S3)`, `Groupes` (`> 1` pour formateur), `Formateurs` (admin/root), `État` (`ouverte` / `cloturee` / `a_verifier`) et `Origine` (`auto` / `manuelle`).
- **Relations Eager-Loadées :** `['seancePlanning.groupe', 'seancePlanning.emploiTemps.formateur']`.
- **Tri & Polling TableUI :** `defaultSort()` (`date_seance DESC, id DESC`) ; `$tableRefreshInterval = 3000`.
- **Cloisonnement :** `allQuery()` restreint aux séances du formateur connecté et applique les filtres virtuels.
- **Validation Requête & `DataCalcul` :** [SeanceFormationRequest.php](file:///c:/AppServer/solicode-lms/modules/PkgAbsences/App/Requests/SeanceFormationRequest.php) exige `seance_planning_id` (portant obligatoirement `groupe_id` et `code_seance`). Lors du choix de la séance planifiée (`data-calcul="true"` ➔ `POST seanceFormations.dataCalcul`), `SeanceFormationService::dataCalcul()` retourne `groupe_label`, `creneau_label` et `code_seance_calcule`.
- **Hooks, Commande Artisan & Méthodes Clés :**
  - `dataCalcul($data)` : pré-remplit `date_seance`, `est_cloturee`, `groupe_label`, `creneau_label` et `code_seance_calcule`.
  - `beforeCreateRules(&$data)` : si `seance_planning_id` est absent, crée automatiquement l'`EmploiTemp` et la `SeancePlanning` correspondante ; bloque les doublons par `BlException` ; capture `est_creee_automatiquement`.
  - `afterCreateRules($seanceFormation)` : confirme la `SeancePlanning`, initialise les présences, déclenche `cloturerSeancesAutomatiquesPrecedentes()` et émet un avertissement `warning` pour les séances manuelles déjà passées.
  - Commande `pkg-absences:sync-seances` ([SyncSeancesAutomatiquesCommand.php](file:///c:/AppServer/solicode-lms/modules/PkgAbsences/App/Console/Commands/SyncSeancesAutomatiquesCommand.php)) planifiée toutes les 5 minutes (`everyFiveMinutes()`) dans `PkgAbsencesServiceProvider` + synchronisation temps réel sur `presences.checkActive` / `_startup_modal` / `seanceFormations.index`.
  - `cloturerSeance($seanceFormationId)` : valide d'abord les présences `À vérifier` comme `PRESENT`, passe `est_cloturee = true` et marque les `EN_ATTENTE` comme `ABSENT`.

### `PresenceService` (`Modules\PkgAbsences\Services\PresenceService`)
- **Architecture par Traits Spécialisés (< 300 lignes par fichier) :**
  - `PresenceActionsTrait` : `initialiserPresencesPourSeance()`, `getPresenceAConfirmerPourApprenant()`, `confirmerPresenceApprenant()`, `validerPresence()`, `validerToutesConfirmationsSeance()`, `marquerTousEnAttentePresents()`, `marquerTousEnAttenteAbsents()`, `marquerNonConfirmesAbsents()`.
  - `PresenceStateTrait` : constantes et calcul des 4 états (`STATUT_EN_ATTENTE`, `STATUT_A_VERIFIER`, `STATUT_PRESENT`, `STATUT_ABSENT`), `formatPresencePourModale()`, `hasActivitePedagogiquePendantSeance()`, `getStatutCountsForSeance()`.
  - `PresenceFilterTrait` : filtres `FilterUI` (`date_debut`, `date_fin`, `S1/S2/S3`, `Groupes` caché pour `apprenant` et conditionnel `> 1` pour `formateur`, `Formateurs` affiché pour `apprenant` s'il a `> 1` formateur), filtre virtuel `statut_calcule` dans `allQuery()`, et cloisonnement par rôle.
  - `PresenceTacheSyncTrait` : hooks `beforeUpdateRules` / `afterUpdateRules` / `afterCreateRules` synchronisant les tâches dont le workflow figure dans `PresenceService::$workflowCodesTachesABasculerSurAbsence` (`['IN_PROGRESS']` par défaut) lors du passage à `ABSENT`, et restaurant les tâches tracées dans `presence_tache_absences` en cas de correction `Absent ➔ Présent`.
- **Tri par défaut & Polling TableUI :** nom de l'apprenant (`apprenants.nom ASC, apprenants.prenom ASC`) puis date de séance (`seance_formations.date_seance DESC, presences.id DESC`), `$tableRefreshInterval = 3000`, et `$workflowCodesTachesABasculerSurAbsence = ['IN_PROGRESS']`.
- **Relations Eager-Loadées :** `['apprenant', 'seanceFormation.seancePlanning.groupe', 'seanceFormation.seancePlanning.emploiTemps.formateur']`.

---

## 4. Particularités UI, Routes Custom & Droits d'Accès

### Routes `.custom.` & Contrôleurs
- [pkgAbsences.custom.php](file:///c:/AppServer/solicode-lms/modules/PkgAbsences/Routes/pkgAbsences.custom.php) (chargé en priorité `0` avant les routes resource Gapp) :
  - **Apprenant :** `GET presences/check-active` (`presences.checkActive`), `POST presences/confirmer-ma-presence` (`presences.confirmerMaPresence`).
  - **Formateur :** `GET emploiTemps/{id}/cloner` (`emploiTemps.cloner`), `POST emploiTemps/{id}/activer` (`emploiTemps.activer`), `PATCH presences/{id}/statut` (`presences.changerStatut`), `GET seancePlannings/a-confirmer` (`seancePlannings.aConfirmer`), `POST seancePlannings/creer-et-confirmer` (`seancePlannings.creerEtConfirmer`), `POST seancePlannings/{id}/confirmer` (`seancePlannings.confirmer`), `POST seanceFormations/{id}/valider-confirmes` (`seanceFormations.validerConfirmes`), `POST seanceFormations/{id}/marquer-tous-presents` (`seanceFormations.marquerTousPresents`), `POST seanceFormations/{id}/marquer-tous-absents` (`seanceFormations.marquerTousAbsents`), `POST seanceFormations/{id}/forcer-confirmation` (`seanceFormations.forcerConfirmation`), `POST seanceFormations/{id}/cloturer` (`seanceFormations.cloturer`), `POST seanceFormations/{id}/reouvrir` (`seanceFormations.reouvrir`).
- `EmploiTempController` ajoute `cloner()`, `activer()` et `store()` (redirection vers `show`), et `emploiTemp/custom/_index.blade.php` configure `afterCreateAction = 'show'` ; `SeanceFormationController` surcharge `dataForShowView()` et `store()` (redirection vers `show`), et `seanceFormation/custom/_index.blade.php` configure `afterCreateAction = 'show'` pour ouvrir directement l'appel après création.

### Vues `custom/` & Modales au Démarrage
- **Modale Apprenant :** `resources/views/presence/custom/_startup_modal.blade.php` (incluse dans `resources/views/layouts/admin.blade.php` pour le rôle `apprenant`) — s'affiche au démarrage et surveille périodiquement (`120s`) le passage entre séances (`S1`, `S2`, `S3`).
- **Invite Formateur :** `resources/views/seancePlanning/custom/_confirm_modal.blade.php` (incluse dans `resources/views/layouts/admin.blade.php` pour le rôle `formateur`).
- **Tableaux & Formulaires `TableUI / FilterUI` :**
  - `presence/custom/_table.blade.php` : tableau condensé à 3 colonnes (`Apprenant`, `Séance`, `État`) + boutons rapides `Présent` (`fa-user-check`) / `Absent` (`fa-user-times`) et synchronisation temps réel (`1s`).
  - `seanceFormation/custom/_table.blade.php`, `_show.blade.php`, `_fields.blade.php` : tableau sobre à 3 colonnes (puces blanches bordées + point indicateur `8px` et barre `4px`, tag `Auto`, horaires `debut`–`fin`), bouton d'appel `Appel` (`fa-clipboard-check`), feuille de présence embarquée (`TableUI` + polling paramétré), barre d'actions neutre (`Valider confirmés`, menu `Appel groupé`, `Forcer confirmation apprenant`, `Clôturer` / `Réouvrir`) et formulaire `DataCalcul` (`data-calcul="true"`) sur `groupe_label` / `creneau_label`.
  - `seancePlanning/custom/_table.blade.php`, `emploiTemp/custom/_table.blade.php` (tableau sobre à 3 colonnes : `Emploi du temps`, `Statut & Automatisation`, `Actions` avec `Créneaux`, `Activer`, `Cloner`), `emploiTemp/custom/_show.blade.php`, `emploiTemp/custom/_fields.blade.php` (`<input type="date">` + aide `31/07`), `emploiTemp/custom/_index.blade.php` (`afterCreateAction = 'show'`) et `layouts/custom/_sidebar.blade.php`.

### Permissions Spatie (`Database/Seeders/`)
- Seeders Gapp : `EmploiTempSeeder`, `SeancePlanningSeeder`, `SeanceFormationSeeder`, `PresenceSeeder`.
- Seeder dédié [PkgAbsencesPermissionsSeeder.php](file:///c:/AppServer/solicode-lms/modules/PkgAbsences/Database/Seeders/PkgAbsencesPermissionsSeeder.php) :
  - **`formateur` :** `Édition` sur `EmploiTemp`, `SeancePlanning`, `SeanceFormation` ; `Lecture` (`index-presence`, `show-presence`, `getData-presence`) + `export-presence` sur `Presence` (création/édition/suppression directes révoquées ; l'appel passe par `presences.changerStatut`).
  - **`apprenant` :** `Lecture` (`index-presence`, `show-presence`, `getData-presence`) sur `Presence`.
  - **`admin` & `admin-formateur` :** aucun droit attribué par ce seeder (conformément au choix projet documenté dans `deploy/updates/update_23-GestionAbsence.md`).
