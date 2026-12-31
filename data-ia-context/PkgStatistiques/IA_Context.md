# IA Context : `PkgStatistiques`

> **Rôle :** Moteur central de calcul, mise en cache et invalidation des statistiques métier pour les Tableaux de bord (`PkgWidgets`), les Consoles de Pilotage, l'Analytique et les Exports.
> **Conception :** `data-conception/10.Pilotage-Communication/packages/PkgStatistiques/` (`classes.md`, `classes.mmd`, `regles-conception.md`)
> **Skill gouverneur :** `skills/dev-widgets/SKILL.md`

## 1. Architecture & Classes Clés (`modules/PkgStatistiques/`)
- `App/Enums/StatRegimeEnum.php` : les `4` régimes officiels (`JIT`, `CACHE_COURT`, `CALCULE_UNE_SEULE_FOIS`, `CACHE_LONG_ASYNC`).
- `Services/StatEngine.php` : orchestrateur enregistré en **`scoped`** dans `PkgStatistiquesServiceProvider` (1 instance par requête HTTP, mémoïsation intra-requête + cache versionné + horodatage `getOldestComputedAt()`).
- `Services/StatVersionResolver.php` : clés versionnées par groupe et domaine (`stat_ver:groupe:{id}:{domain}`, `stat_ver:global:{domain}`), compatible `database`/`file`/`redis` sans `Cache::tags()`.
- `Services/DTO/{StatScope,StatMetricResult}.php` et `Services/Contracts/StatMetricProviderInterface.php`.
- `Listeners/StatLifecycleInvalidationListener.php` : écoute `EntityLifecycleEvent` (`Base3Service` / `YamlBase3Service` / bulk).

## 2. Invalidation Gapp-Native (`Modules\Core\Models\BaseModel`)
- `BaseModel` utilise `Modules\Core\App\Traits\HasStatInvalidation` (`bootHasStatInvalidation()`).
- Chaque modèle source déclare `public array $statInvalidationDomains = [...]` (`RealisationTache`, `Presence`, `SeanceFormation`, `Discussion`, `DiscussionMessage`, `TacheAffectation`).
- Toute mutation `saved` / `deleted` planifie `DB::afterCommit()` ➔ `StatVersionResolver::bumpForModel($model)`.

## 3. Fournisseurs Enregistrés (`Services/Providers/`)
- `EngagementStatsProvider` (`stats.engagement.seance`, `CACHE_COURT`)
- `EncadrementStatsProvider` (`stats.encadrement.tuto`, `CACHE_COURT`)
- `ValidationStatsProvider` (`stats.validation.file`, `CACHE_COURT`)
- `BlocageStatsProvider` (`stats.blocage.ouverts`, `CACHE_COURT`)
- `ApprenantDashboardStatsProvider` (`stats.apprenant.synthese`, `JIT`)
- `CoordReferentielStatsProvider` (`stats.coordinateur.referentiel`, `CACHE_COURT`)
- `AssiduiteStatsProvider` (`stats.surveillant.assiduite`, `CACHE_COURT`)
- `CentrePilotageStatsProvider` (`stats.centre.pilotage`, `CACHE_LONG_ASYNC`)

## 4. Règles Inviolables
- **Encapsulation stricte :** zéro `DB::table(...)` ni `Model::query()` dans `modules/PkgStatistiques/Services/Providers/` ; chaque `StatProvider` délègue exclusivement aux Services métiers propriétaires (`*StatsTrait.php`), garanti par `StatEngineTest::test_stat_providers_never_query_database_directly`.
- Zéro écriture SQL (`INSERT`/`UPDATE`/`DELETE`) dans `compute()`.
- Zéro `Carbon::diffInMinutes($now)` brut sur les durées apprenants : utiliser `SessionTimeCalculatorService`.
- Zéro `->get()` Eloquent complet sur l'année dans les agrégations Centre (`CACHE_LONG_ASYNC` = SQL agrégé pur dans le Service propriétaire).
