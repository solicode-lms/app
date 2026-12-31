<?php

namespace Tests\Feature\PkgWidgets\Collaboration;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetUtilisateurService;
use Modules\PkgWidgets\Widgets\SuiviTaches\EncadrementTacheEnCoursWidget;
use Modules\PkgWidgets\Widgets\SuiviTaches\LiveCodingTutorielWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Tests\TestCase;

class DashboardRefreshAndProjectOrderTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('widgets') || !Schema::hasTable('widget_utilisateurs')) {
            $this->markTestSkipped('Tables PkgWidgets absentes.');
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_dashboard_freshness_version_stays_stable_across_minutes_and_check_updates_endpoint_works(): void
    {
        $role = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $perm = Permission::firstOrCreate(['name' => 'index-widgetUtilisateur', 'guard_name' => 'web'], ['reference' => 'index-widgetUtilisateur']);
        if (!$role->hasPermissionTo($perm)) {
            $role->givePermissionTo($perm);
        }

        $user = User::create([
            'name' => 'Testeur Refresh ' . Str::random(5),
            'email' => 'refresh.' . Str::lower(Str::random(6)) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-REF-' . Str::random(5),
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        $service = app(WidgetUtilisateurService::class);
        $this->assertNull($service->getTableRefreshInterval());

        $this->actingAs($user);

        $defaultParams = [
            'search' => '',
            'sort' => 'ordre',
            'dir' => 'asc',
            'page' => 1,
            'per_page' => 25,
            'filters' => [],
            'view_type' => 'widgets',
        ];

        Carbon::setTestNow(Carbon::create(2026, 12, 29, 10, 0, 0));
        $v1 = $service->getRefreshVersionHash($defaultParams, $user);

        Carbon::setTestNow(Carbon::create(2026, 12, 29, 10, 15, 0));
        $v2 = $service->getRefreshVersionHash($defaultParams, $user);

        $this->assertNotNull($v1);
        $this->assertSame($v1, $v2, 'Le hash de fraîcheur ne doit pas changer avec la seule horloge.');

        $this->actingAs($user)
            ->getJson(route('widgetUtilisateurs.checkUpdates', ['_known_version' => $v1]))
            ->assertOk()
            ->assertJson([
                'up_to_date' => true,
                'version' => $v1,
            ]);

        $this->actingAs($user)
            ->getJson(route('widgetUtilisateurs.checkUpdates', ['version' => $v1]))
            ->assertOk()
            ->assertJson([
                'up_to_date' => true,
                'version' => $v1,
            ]);

        $this->actingAs($user)
            ->getJson(route('widgetUtilisateurs.checkUpdates', ['_known_version' => 'stale-version']))
            ->assertOk()
            ->assertJson([
                'up_to_date' => false,
                'version' => $v1,
            ]);

        $dashboardHtml = $this->actingAs($user)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('autoRefreshOnStale', $dashboardHtml);
        $this->assertStringContainsString('data-dashboard-auto-updating="1"', $dashboardHtml);
        $this->assertStringContainsString('Le tableau de bord est en cours de mise', $dashboardHtml);
    }

    public function test_widget_filter_context_sorts_projects_by_ordre_ascending(): void
    {
        $uid = Str::upper(Str::random(5));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $filiere = Filiere::firstOrCreate(
            ['code' => 'FIL-' . $uid],
            ['nom' => 'Filière ' . $uid, 'reference' => 'FIL-' . $uid]
        );
        $role = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);

        $user = User::create([
            'name' => 'Formateur Ordre ' . $uid,
            'email' => 'ordre.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-ORD-' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        $formateur = Formateur::create([
            'nom' => 'Form',
            'prenom' => $uid,
            'email' => $user->email,
            'user_id' => $user->id,
            'reference' => 'FRM-' . $uid,
        ]);

        $p1 = Projet::create(['titre' => 'Projet Z (ordre 20)', 'ordre' => 20, 'filiere_id' => $filiere->id, 'formateur_id' => $formateur->id, 'reference' => 'PRJ-A-' . $uid]);
        $p2 = Projet::create(['titre' => 'Projet A (ordre 1)', 'ordre' => 1, 'filiere_id' => $filiere->id, 'formateur_id' => $formateur->id, 'reference' => 'PRJ-B-' . $uid]);
        $p3 = Projet::create(['titre' => 'Projet M (ordre 10)', 'ordre' => 10, 'filiere_id' => $filiere->id, 'formateur_id' => $formateur->id, 'reference' => 'PRJ-C-' . $uid]);

        $groupe = Groupe::create([
            'code' => 'GRP-' . $uid,
            'nom' => 'Groupe ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-' . $uid,
        ]);

        foreach ([$p1, $p2, $p3] as $idx => $proj) {
            AffectationProjet::create([
                'projet_id' => $proj->id,
                'groupe_id' => $groupe->id,
                'annee_formation_id' => $annee->id,
                'date_debut' => now()->subDays(2),
                'date_fin' => now()->addDays(5),
                'reference' => 'AFF-' . $idx . '-' . $uid,
            ]);
        }

        $ctx = WidgetFilterContext::fromArray(['groupe_ids' => [$groupe->id]], $user);
        $options = $ctx->getAvailableOptions($user);

        $orderedIds = collect($options['projets'])
            ->whereIn('id', [$p1->id, $p2->id, $p3->id])
            ->pluck('id')
            ->values()
            ->all();

        $this->assertSame([$p2->id, $p3->id, $p1->id], $orderedIds);
    }

    public function test_live_coding_tutoriel_and_encadrement_widgets_expose_presenter_followers_and_grouped_links(): void
    {
        $lcWidgetRecord = Widget::where('type', LiveCodingTutorielWidget::class)->first();
        if (!$lcWidgetRecord) {
            $this->markTestSkipped('Migration activate_live_coding_tutoriel_widget non exécutée.');
        }

        $this->assertSame(WidgetEtatEnum::ACTIF->value, $lcWidgetRecord->etat?->value ?? $lcWidgetRecord->etat);

        $uid = Str::upper(Str::random(5));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $filiere = Filiere::firstOrCreate(['code' => 'FIL-LC-' . $uid], ['nom' => 'Filière ' . $uid, 'reference' => 'FIL-LC-' . $uid]);
        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $roleApprenant = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

        $userForm = User::create([
            'name' => 'Formateur LC ' . $uid,
            'email' => 'form.lc.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FLC-' . $uid,
            'must_change_password' => false,
        ]);
        $userForm->assignRole($roleFormateur);
        $formateur = Formateur::create(['nom' => 'Form', 'prenom' => $uid, 'email' => $userForm->email, 'user_id' => $userForm->id, 'reference' => 'FRM-LC-' . $uid]);

        $groupe = Groupe::create(['code' => 'GLC-' . $uid, 'nom' => 'Groupe LC ' . $uid, 'filiere_id' => $filiere->id, 'annee_formation_id' => $annee->id, 'reference' => 'GLC-' . $uid]);
        $projet = Projet::create(['titre' => 'Projet LC ' . $uid, 'ordre' => 1, 'filiere_id' => $filiere->id, 'formateur_id' => $formateur->id, 'reference' => 'PRJ-LC-' . $uid]);
        $aff = AffectationProjet::create(['projet_id' => $projet->id, 'groupe_id' => $groupe->id, 'annee_formation_id' => $annee->id, 'date_debut' => now()->subDay(), 'date_fin' => now()->addDays(4), 'reference' => 'AFF-LC-' . $uid]);

        $tache = Tache::create(['ordre' => 1, 'titre' => 'Tache Tutoriel LC ' . $uid, 'projet_id' => $projet->id, 'is_live_coding_task' => true, 'reference' => 'TCH-LC-' . $uid]);
        $ta = TacheAffectation::create(['tache_id' => $tache->id, 'affectation_projet_id' => $aff->id, 'pourcentage_realisation_live_coding' => 50, 'reference' => 'TA-LC-' . $uid]);

        $wfLc = WorkflowTache::where('code', 'IN_LIVE_CODING')->first();
        $wfIp = WorkflowTache::where('code', 'IN_PROGRESS')->first();
        $etatRp = EtatsRealisationProjet::first();
        if (!$wfLc || !$wfIp || !$etatRp) {
            $this->markTestSkipped('Workflows IN_LIVE_CODING / IN_PROGRESS requis.');
        }

        $etatLc = EtatRealisationTache::firstOrCreate(['workflow_tache_id' => $wfLc->id, 'formateur_id' => $formateur->id], ['nom' => 'En Live Coding', 'reference' => 'ERT-LC-' . $uid]);
        $etatIp = EtatRealisationTache::firstOrCreate(['workflow_tache_id' => $wfIp->id, 'formateur_id' => $formateur->id], ['nom' => 'En cours', 'reference' => 'ERT-IP-' . $uid]);

        $uPres = User::create(['name' => 'Presentateur', 'email' => 'pres.' . strtolower($uid) . '@example.test', 'password' => Hash::make('password'), 'reference' => 'UP-' . $uid, 'must_change_password' => false]);
        $uPres->assignRole($roleApprenant);
        $aPres = Apprenant::create(['nom' => 'Ali', 'prenom' => 'Presentateur', 'user_id' => $uPres->id, 'groupe_id' => $groupe->id, 'reference' => 'AP-' . $uid]);
        $aPres->groupes()->syncWithoutDetaching([$groupe->id]);

        $uSuiv = User::create(['name' => 'Suiveur', 'email' => 'suiv.' . strtolower($uid) . '@example.test', 'password' => Hash::make('password'), 'reference' => 'US-' . $uid, 'must_change_password' => false]);
        $uSuiv->assignRole($roleApprenant);
        $aSuiv = Apprenant::create(['nom' => 'Sara', 'prenom' => 'Suiveuse', 'user_id' => $uSuiv->id, 'groupe_id' => $groupe->id, 'reference' => 'AS-' . $uid]);
        $aSuiv->groupes()->syncWithoutDetaching([$groupe->id]);

        $rpPres = RealisationProjet::create(['affectation_projet_id' => $aff->id, 'apprenant_id' => $aPres->id, 'etats_realisation_projet_id' => $etatRp->id, 'reference' => 'RPP-' . $uid]);
        $rpSuiv = RealisationProjet::create(['affectation_projet_id' => $aff->id, 'apprenant_id' => $aSuiv->id, 'etats_realisation_projet_id' => $etatRp->id, 'reference' => 'RPS-' . $uid]);

        RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $rpPres->id,
            'etat_realisation_tache_id' => $etatLc->id,
            'is_live_coding' => true,
            'reference' => 'RTP-' . $uid,
        ]);
        RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $rpSuiv->id,
            'etat_realisation_tache_id' => $etatIp->id,
            'is_live_coding' => false,
            'reference' => 'RTS-' . $uid,
        ]);

        $ctx = WidgetFilterContext::fromArray(['groupe_ids' => [$groupe->id], 'projet_ids' => [$projet->id]], $userForm);
        $lcResult = app(LiveCodingTutorielWidget::class)->getData($userForm, null, $ctx);
        $this->assertTrue($lcResult->canRenderData());
        $lcPayload = $lcResult->payload;
        $this->assertCount(1, $lcPayload['items']);
        $this->assertStringContainsString('Ali', $lcPayload['items'][0]['presenter_name']);
        $this->assertCount(1, $lcPayload['items'][0]['followers']);
        $this->assertStringContainsString('Sara', $lcPayload['items'][0]['followers'][0]['name']);

        $encResult = app(EncadrementTacheEnCoursWidget::class)->getData($userForm, null, $ctx);
        $this->assertTrue($encResult->canRenderData());
        $groups = collect($encResult->payload['state_groups'] ?? []);
        $inProgressGroup = $groups->firstWhere('key', 'in_progress');
        $liveCodingGroup = $groups->firstWhere('key', 'live_coding');

        $this->assertNotNull($inProgressGroup);
        $this->assertTrue($inProgressGroup['default_open']);
        $this->assertNotNull($liveCodingGroup);
        $this->assertFalse($liveCodingGroup['default_open']);

        $consultClassUrl = $encResult->payload['live_coding_summaries'][0]['consult_class_url'] ?? '';
        $this->assertStringContainsString('RealisationProjet.Affectation_projet_id', $consultClassUrl);
        $this->assertStringContainsString('tache_id', $consultClassUrl);

        $firstActionUrl = $inProgressGroup['rows'][0][1]['items'][0]['url'] ?? '';
        $this->assertStringContainsString('RealisationProjet.Apprenant_id', $firstActionUrl);
    }
}
