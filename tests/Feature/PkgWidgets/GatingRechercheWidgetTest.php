<?php

namespace Tests\Feature\PkgWidgets;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Core\Models\SysColor;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Database\Seeders\DefaultChercheurPermission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\PhaseEvaluation;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\LiveCoding;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgStatistiques\App\Enums\StatRegimeEnum;
use Modules\PkgStatistiques\Services\DTO\StatScope;
use Modules\PkgStatistiques\Services\Providers\GatingRechercheStatsProvider;
use Modules\PkgStatistiques\Services\StatEngine;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Widgets\Recherche\GatingRechercheWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Tests\TestCase;

class GatingRechercheWidgetTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('widgets') || !Schema::hasTable('affectation_projets') || !Schema::hasTable('live_codings')) {
            $this->markTestSkipped('Base de test non migrée pour PkgWidgets / PkgRealisationTache.');
        }
    }

    private function createEtat(int $formateurId, WorkflowTacheEnum $enum, string $uid): EtatRealisationTache
    {
        $wf = WorkflowTache::firstOrCreate(
            ['code' => $enum->value],
            [
                'titre' => $enum->label(),
                'description' => $enum->description(),
                'ordre' => $enum->defaultOrdre(),
                'reference' => $enum->value,
            ]
        );

        $color = SysColor::firstOrCreate(['reference' => 'indigo'], ['name' => 'Indigo', 'hex' => '#6610f2']);

        $payload = [
            'nom' => $enum->label(),
            'description' => $enum->description(),
            'ordre' => $enum->defaultOrdre(),
            'formateur_id' => $formateurId,
            'workflow_tache_id' => $wf->id,
            'sys_color_id' => $color->id,
            'is_editable_only_by_formateur' => $enum->isEditableOnlyByFormateur(),
            'reference' => 'ERT-TST-' . $formateurId . '-' . $enum->value . '-' . $uid,
        ];
        if (EtatRealisationTache::hasWorkflowCodeColumn()) {
            $payload['workflow_code'] = $enum->value;
        }

        return EtatRealisationTache::create($payload);
    }

    private function seedGatingScenario(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        SysColor::firstOrCreate(['reference' => 'indigo'], ['name' => 'Indigo', 'hex' => '#6610f2']);

        (new DefaultChercheurPermission())->run();
        $roleChercheur = Role::where('name', Role::CHERCHEUR_ROLE)->firstOrFail();
        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $roleApprenant = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

        $userChercheur = User::create([
            'name' => 'Chercheur ' . $uid,
            'email' => 'ch.gt.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-CH-' . $uid,
            'must_change_password' => false,
        ]);
        $userChercheur->assignRole($roleChercheur);

        $userFormateur = User::create([
            'name' => 'Formateur ' . $uid,
            'email' => 'frm.gt.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FRM-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur->assignRole($roleFormateur);
        $formateur = Formateur::create([
            'matricule' => 'MAT-FRM-' . $uid,
            'nom' => 'Formateur',
            'prenom' => 'Test ' . $uid,
            'user_id' => $userFormateur->id,
            'reference' => 'FRM-' . $uid,
        ]);

        Auth::setUser($userFormateur);

        $filiere = Filiere::create(['code' => 'FIL-' . $uid, 'nom' => 'Filière ' . $uid, 'reference' => 'FIL-' . $uid]);
        $groupe1 = Groupe::create([
            'code' => 'G1-' . $uid,
            'nom' => 'Groupe 1 ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'G1-' . $uid,
        ]);
        $groupe2 = Groupe::create([
            'code' => 'G2-' . $uid,
            'nom' => 'Groupe 2 ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'G2-' . $uid,
        ]);

        $apprenants = [];
        $apprenantUsers = [];
        foreach ([1, 2, 3, 4, 5] as $i) {
            $u = User::create([
                'name' => "SecretGating{$i} {$uid}",
                'email' => "app{$i}.gt." . strtolower($uid) . '@example.test',
                'password' => Hash::make('password'),
                'reference' => "USR-GA{$i}-" . $uid,
                'must_change_password' => false,
            ]);
            $u->assignRole($roleApprenant);
            $apprenantUsers[$i] = $u;
            $apprenants[$i] = Apprenant::create([
                'nom' => "NomSecretG{$i}",
                'prenom' => "PrenomSecretG{$i}",
                'prenom_arab' => 'اسم',
                'nom_arab' => 'نسب',
                'tele_num' => '060000010' . $i,
                'matricule' => "MAT-GSEC-{$i}-" . $uid,
                'sexe' => 'M',
                'actif' => $i !== 5, // Apprenant #5 inactif pour vérifier la parité KPI === Détail
                'user_id' => $u->id,
                'groupe_id' => $i <= 3 || $i === 5 ? $groupe1->id : $groupe2->id,
                'reference' => "GAPPR-{$i}-" . $uid,
            ]);
        }

        $projet = Projet::create([
            'titre' => 'Projet Prototype ' . $uid,
            'travail_a_faire' => 'Travail test',
            'critere_de_travail' => 'Critères test',
            'groupe_id' => $groupe1->id,
            'formateur_id' => $formateur->id,
            'filiere_id' => $filiere->id,
            'is_session_formation' => true,
            'reference' => 'PRJ-GT-' . $uid,
        ]);

        $aff1 = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe1->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => '2026-12-10 09:00:00',
            'date_fin' => '2026-12-28 18:00:00',
            'reference' => 'AFF1-' . $uid,
        ]);
        $aff2 = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe2->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => '2026-12-12 09:00:00',
            'date_fin' => '2026-12-29 18:00:00',
            'reference' => 'AFF2-' . $uid,
        ]);

        // Session 1 : 1er essai (true), après rattrapage (false + date_validation), Non validé (false + null) => 33.3% (Alerte)
        RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenants[1]->id,
            'date_debut' => '2026-12-10',
            'cache_est_valide_prototype_premier_essai' => true,
            'cache_date_validation_prototype' => Carbon::parse('2026-12-15 10:00:00'),
            'cache_nombre_tentatives_prototype' => 1,
            'reference' => 'RPG1-' . $uid,
        ]);
        RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenants[2]->id,
            'date_debut' => '2026-12-10',
            'cache_est_valide_prototype_premier_essai' => false,
            'cache_date_validation_prototype' => Carbon::parse('2026-12-16 11:00:00'),
            'cache_nombre_tentatives_prototype' => 2,
            'reference' => 'RPG2-' . $uid,
        ]);
        RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenants[3]->id,
            'date_debut' => '2026-12-10',
            'cache_est_valide_prototype_premier_essai' => false,
            'cache_date_validation_prototype' => null,
            'cache_nombre_tentatives_prototype' => 1,
            'reference' => 'RPG3-' . $uid,
        ]);
        // Apprenant inactif (ne doit être compté NI dans le KPI NI dans le détail)
        RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenants[5]->id,
            'date_debut' => '2026-12-10',
            'cache_est_valide_prototype_premier_essai' => true,
            'cache_date_validation_prototype' => Carbon::parse('2026-12-15 10:00:00'),
            'cache_nombre_tentatives_prototype' => 1,
            'reference' => 'RPG5-INACTIF-' . $uid,
        ]);

        // Session 2 : Apprenant 4 non évalué (numérotation globale séquentielle #1..#4)
        $rp4 = RealisationProjet::create([
            'affectation_projet_id' => $aff2->id,
            'apprenant_id' => $apprenants[4]->id,
            'date_debut' => '2026-12-12',
            'cache_est_valide_prototype_premier_essai' => null,
            'cache_date_validation_prototype' => null,
            'cache_nombre_tentatives_prototype' => 0,
            'reference' => 'RPG4-' . $uid,
        ]);

        WidgetRegistry::flush();
        app(WidgetService::class)->syncFromRegistry();
        $widget = Widget::where('reference', 'GatingRechercheWidget')->firstOrFail();
        $widget->forceFill(['is_active' => true])->save();
        $widget->roles()->sync([$roleChercheur->id]);

        $roleAdmin = Role::firstOrCreate(['name' => Role::RESPONSABLE_FORMATION_ROLE, 'guard_name' => 'web'], ['reference' => Role::RESPONSABLE_FORMATION_ROLE]);
        $userAdmin = User::create([
            'name' => 'Admin ' . $uid,
            'email' => 'adm.gt.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-GADM-' . $uid,
            'must_change_password' => false,
        ]);
        $userAdmin->assignRole($roleAdmin);

        return compact(
            'uid', 'userChercheur', 'userFormateur', 'userAdmin', 'formateur',
            'filiere', 'groupe1', 'groupe2', 'projet', 'aff1', 'aff2', 'rp4', 'apprenantUsers'
        );
    }

    public function test_gating_uses_pkg_statistiques_matches_detail_excludes_inactive_and_removes_remediation(): void
    {
        $ctx = $this->seedGatingScenario();
        $filterContext = WidgetFilterContext::fromRequest($ctx['userChercheur'], [
            'projet_id' => $ctx['projet']->id,
        ]);

        // Vérification directe via StatEngine (CACHE_LONG_ASYNC + parité avec le détail)
        $statEngine = app(StatEngine::class);
        $scope = StatScope::fromDashboardContext($ctx['userChercheur'], ['role' => Role::CHERCHEUR_ROLE], $filterContext, true);
        $statResult = $statEngine->resolve(GatingRechercheStatsProvider::KEY, $scope);
        $this->assertSame(StatRegimeEnum::CACHE_LONG_ASYNC, $statResult->regime);
        $this->assertSame('33.3%', $statResult->payload['data']['taux_gating_global_formate']);
        $this->assertSame(4, $statResult->payload['data']['total_apprenants']); // Apprenant #5 inactif exclu
        $this->assertSame(3, $statResult->payload['data']['total_evalues']);

        /** @var GatingRechercheWidget $widget */
        $widget = app(GatingRechercheWidget::class);
        $widget->setFilterContext($filterContext);
        $res = $widget->getData($ctx['userChercheur']);
        $widget->setFilterContext(null);

        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertSame('33.3%', $res->payload['display']);
        $this->assertSame('Alerte', $res->payload['highlight']);
        $this->assertSame('danger', $res->payload['highlight_tone']);
        $this->assertSame(StatRegimeEnum::CACHE_LONG_ASYNC->value, $res->payload['regime']);
        $this->assertStringNotContainsString('remédiation', mb_strtolower((string) ($res->payload['note'] ?? '')));
        $this->assertStringNotContainsString('remédiation', mb_strtolower((string) $widget->defaultDefinitionMetier()));

        // Parité stricte KPI === Détail anonymisé (zéro id/matricule et #1..#4)
        $detail = app(RealisationProjetService::class)->getWidgetGatingDetail(
            ['projet_id' => $ctx['projet']->id],
            true
        );
        $this->assertSame($statResult->payload['data']['taux_gating_global'], $detail['taux_gating']);
        $this->assertSame(4, $detail['counts']['total_apprenants']);
        $this->assertSame(3, $detail['counts']['total_evalues']);
        $this->assertSame(1, $detail['counts']['valides_1er']);
        $this->assertSame(1, $detail['counts']['valides_rattrapage']);
        $this->assertSame(1, $detail['counts']['non_valides']);
        $this->assertSame(1, $detail['counts']['non_evalues']);

        $noms = array_column($detail['apprenants'], 'nom_complet');
        $this->assertSame(['Apprenant #1', 'Apprenant #2', 'Apprenant #3', 'Apprenant #4'], $noms);
        foreach ($detail['apprenants'] as $row) {
            $this->assertArrayNotHasKey('id', $row);
            $this->assertArrayNotHasKey('matricule', $row);
        }

        // Fragment modal (?modal=1) : zéro « remédiation », zéro donnée nominative
        $modalHtml = $this->actingAs($ctx['userChercheur'])
            ->get(route('admin.PkgTableauBord.indicateurs.gating', [
                'projet_id' => $ctx['projet']->id,
                'from' => 'chercheur',
                'modal' => 1,
            ]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Validation du Prototype au 1er essai', $modalHtml);
        $this->assertStringContainsString('Réussite finale (avec rattrapage)', $modalHtml);
        $this->assertStringNotContainsString('remédiation', mb_strtolower($modalHtml));
        $this->assertStringNotContainsString('IND-101', $modalHtml);
        $this->assertStringNotContainsString('NomSecretG', $modalHtml);
        $this->assertStringNotContainsString('MAT-GSEC-', $modalHtml);
        $this->assertStringNotContainsString('<!DOCTYPE html>', $modalHtml);

        // Admin exclu
        $this->assertSame(WidgetEtatEnum::ACCES_INTERDIT, $widget->getData($ctx['userAdmin'])->etat);
        $this->actingAs($ctx['userAdmin'])
            ->get(route('admin.PkgTableauBord.indicateurs.gating', ['projet_id' => $ctx['projet']->id]))
            ->assertStatus(403);
    }

    public function test_en_rattrapage_sets_is_rattrapage_enforces_apprenant_transition_and_classifies_deterministically(): void
    {
        if (!Schema::hasColumn('realisation_taches', 'is_rattrapage')) {
            $this->markTestSkipped('Colonne realisation_taches.is_rattrapage non encore migrée.');
        }

        $ctx = $this->seedGatingScenario();
        $phaseN2 = PhaseEvaluation::firstOrCreate(['code' => 'N2'], ['libelle' => 'Live Coding N2', 'reference' => 'N2']);
        $tache = Tache::create([
            'titre' => 'Prototype Rattrapage ' . $ctx['uid'],
            'projet_id' => $ctx['projet']->id,
            'phase_evaluation_id' => $phaseN2->id,
            'reference' => 'TCH-RAT-' . $ctx['uid'],
        ]);
        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $ctx['aff2']->id,
            'reference' => 'TA-RAT-' . $ctx['uid'],
        ]);

        $etatTodo = $this->createEtat($ctx['formateur']->id, WorkflowTacheEnum::TODO, $ctx['uid']);
        $etatRattrapage = $this->createEtat($ctx['formateur']->id, WorkflowTacheEnum::EN_RATTRAPAGE, $ctx['uid']);
        $etatInProgress = $this->createEtat($ctx['formateur']->id, WorkflowTacheEnum::IN_PROGRESS, $ctx['uid']);
        $etatReadyLc = $this->createEtat($ctx['formateur']->id, WorkflowTacheEnum::READY_FOR_LIVE_CODING, $ctx['uid']);
        $etatValideInter = $this->createEtat($ctx['formateur']->id, WorkflowTacheEnum::VALIDE_INTERMEDIAIRE, $ctx['uid']);

        $rt = RealisationTache::create([
            'realisation_projet_id' => $ctx['rp4']->id,
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'etat_realisation_tache_id' => $etatTodo->id,
            'reference' => 'RT-RAT-' . $ctx['uid'],
        ]);

        $rtService = app(RealisationTacheService::class);

        // 1. Formateur passe la tâche à EN_RATTRAPAGE => is_rattrapage coché automatiquement
        Auth::setUser($ctx['userFormateur']);
        $rtService->update($rt->id, ['etat_realisation_tache_id' => $etatRattrapage->id]);
        $rt->refresh();
        $this->assertTrue((bool) $rt->is_rattrapage);

        $detailRattrapage = app(RealisationProjetService::class)->getWidgetGatingDetail(['groupe_id' => $ctx['groupe2']->id], true);
        $this->assertSame(1, $detailRattrapage['counts']['en_rattrapage']);
        $this->assertSame('0%', $detailRattrapage['taux_gating_formate']);

        // 2. Apprenant ne peut PAS passer de EN_RATTRAPAGE vers IN_PROGRESS
        Auth::setUser($ctx['apprenantUsers'][4]);
        try {
            $rtService->update($rt->id, ['etat_realisation_tache_id' => $etatInProgress->id]);
            $this->fail('Un apprenant ne doit pas pouvoir passer de EN_RATTRAPAGE à IN_PROGRESS.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('etat_realisation_tache_id', $e->errors());
        }

        // 3. Apprenant PEUT passer de EN_RATTRAPAGE vers READY_FOR_LIVE_CODING (et is_rattrapage reste true)
        $rtService->update($rt->id, [
            'etat_realisation_tache_id' => $etatReadyLc->id,
            'is_rattrapage' => false, // tentative apprenant ignorée
        ]);
        $rt->refresh();
        $this->assertTrue((bool) $rt->is_rattrapage);
        $this->assertSame(WorkflowTacheEnum::READY_FOR_LIVE_CODING, $rt->etatRealisationTache->resolveWorkflowEnum());

        // 4. Formateur valide en VALIDE_INTERMEDIAIRE => Validé (après rattrapage) + note_en_attente = true
        Auth::setUser($ctx['userFormateur']);
        $rtService->update($rt->id, ['etat_realisation_tache_id' => $etatValideInter->id]);
        $detailAfter = app(RealisationProjetService::class)->getWidgetGatingDetail(['groupe_id' => $ctx['groupe2']->id], true);
        $this->assertSame(1, $detailAfter['counts']['valides_rattrapage']);
        $this->assertSame(1, $detailAfter['counts']['notes_en_attente']);
        $this->assertSame('100%', $detailAfter['taux_succes_final_formate']);

        // 5. Réversibilité : Formateur décoche is_rattrapage => redevient Validé (1er essai)
        $rtService->update($rt->id, ['is_rattrapage' => false]);
        $detailReversed = app(RealisationProjetService::class)->getWidgetGatingDetail(['groupe_id' => $ctx['groupe2']->id], true);
        $this->assertSame(1, $detailReversed['counts']['valides_1er']);
        $this->assertSame('100%', $detailReversed['taux_gating_formate']);
    }

    public function test_gating_reads_deterministic_n2_state_and_ignores_n1_live_codings_when_cache_is_null(): void
    {
        $ctx = $this->seedGatingScenario();
        $phaseN2 = PhaseEvaluation::firstOrCreate(['code' => 'N2'], ['libelle' => 'Live Coding N2', 'reference' => 'N2']);
        $phaseN1 = PhaseEvaluation::firstOrCreate(['code' => 'N1'], ['libelle' => 'Imiter N1', 'reference' => 'N1']);
        $etatTodo = $this->createEtat($ctx['formateur']->id, WorkflowTacheEnum::TODO, $ctx['uid'] . 'A');
        $etatValideInter = $this->createEtat($ctx['formateur']->id, WorkflowTacheEnum::VALIDE_INTERMEDIAIRE, $ctx['uid'] . 'B');

        // Une tâche N1 avec LiveCoding ne doit jamais polluer le Gating N2
        $tacheN1 = Tache::create([
            'titre' => 'Tuto N1 ' . $ctx['uid'],
            'projet_id' => $ctx['projet']->id,
            'phase_evaluation_id' => $phaseN1->id,
            'reference' => 'TCH-N1-' . $ctx['uid'],
        ]);
        $taN1 = TacheAffectation::create([
            'tache_id' => $tacheN1->id,
            'affectation_projet_id' => $ctx['aff2']->id,
            'reference' => 'TA-N1-' . $ctx['uid'],
        ]);
        $rtN1 = RealisationTache::create([
            'realisation_projet_id' => $ctx['rp4']->id,
            'tache_id' => $tacheN1->id,
            'tache_affectation_id' => $taN1->id,
            'etat_realisation_tache_id' => $etatTodo->id,
            'reference' => 'RT-N1-' . $ctx['uid'],
        ]);
        LiveCoding::create([
            'realisation_tache_id' => $rtN1->id,
            'tentative' => 1,
            'est_valide' => false,
            'date_passage' => Carbon::parse('2026-12-19 10:00:00'),
            'reference' => 'LC-N1-' . $ctx['uid'],
        ]);

        // Tâche N2 validée en VALIDE_INTERMEDIAIRE (note non encore saisie) avec colonnes cache nulles
        $tacheN2 = Tache::create([
            'titre' => 'Prototype Auth ' . $ctx['uid'],
            'projet_id' => $ctx['projet']->id,
            'phase_evaluation_id' => $phaseN2->id,
            'reference' => 'TCH-GT-' . $ctx['uid'],
        ]);
        $taN2 = TacheAffectation::create([
            'tache_id' => $tacheN2->id,
            'affectation_projet_id' => $ctx['aff2']->id,
            'reference' => 'TA-GT-' . $ctx['uid'],
        ]);
        RealisationTache::create([
            'realisation_projet_id' => $ctx['rp4']->id,
            'tache_id' => $tacheN2->id,
            'tache_affectation_id' => $taN2->id,
            'etat_realisation_tache_id' => $etatValideInter->id,
            'reference' => 'RT-GT-' . $ctx['uid'],
        ]);

        DB::table('realisation_projets')
            ->where('id', $ctx['rp4']->id)
            ->update([
                'cache_est_valide_prototype_premier_essai' => null,
                'cache_date_validation_prototype' => null,
                'cache_nombre_tentatives_prototype' => 0,
            ]);

        $kpi = app(RealisationProjetService::class)->getWidgetGatingStats(['groupe_id' => $ctx['groupe2']->id]);
        $detail = app(RealisationProjetService::class)->getWidgetGatingDetail(['groupe_id' => $ctx['groupe2']->id], true);

        $this->assertSame('DISPONIBLE', $kpi['etat']);
        $this->assertSame('100%', $kpi['data']['taux_gating_global_formate']);
        $this->assertSame('100%', $detail['taux_gating_formate']);
        $this->assertSame(1, $detail['counts']['valides_1er']);
        $this->assertSame(1, $detail['counts']['notes_en_attente']);
    }
}
