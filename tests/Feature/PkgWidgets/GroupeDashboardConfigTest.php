<?php

namespace Tests\Feature\PkgWidgets;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
use Modules\Core\Models\UserModelFilter;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgWidgets\Models\GroupeDashboardConfig;
use Modules\PkgWidgets\Models\GroupeDashboardWidget;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Services\WidgetService;
use Tests\TestCase;

class GroupeDashboardConfigTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('widgets') || !Schema::hasTable('groupe_dashboard_configs')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('groupe_dashboard_configs') || !Schema::hasTable('groupe_dashboard_widgets')) {
            $this->markTestSkipped('Exécuter php artisan migrate pour créer groupe_dashboard_configs et groupe_dashboard_widgets.');
        }
    }

    private function grantWidgetPermissions(Role $role, array $abilities): void
    {
        foreach ($abilities as $ability) {
            $perm = Permission::firstOrCreate(
                ['name' => $ability, 'guard_name' => 'web'],
                ['reference' => $ability]
            );
            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }
    }

    private function seedContext(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $sysColor = SysColor::first() ?? SysColor::create([
            'name' => 'info',
            'hex' => '#17a2b8',
            'reference' => 'info-' . $uid,
        ]);

        $filiere = Filiere::create([
            'code' => 'F-' . $uid,
            'nom' => 'Filière ' . $uid,
            'reference' => 'FIL-' . $uid,
        ]);

        $roles = [];
        foreach ([Role::FORMATEUR_ROLE, Role::APPRENANT_ROLE, Role::ADMIN_ROLE] as $roleName) {
            $roles[$roleName] = Role::firstOrCreate(
                ['name' => $roleName, 'guard_name' => 'web'],
                ['reference' => $roleName]
            );
        }

        $this->grantWidgetPermissions($roles[Role::FORMATEUR_ROLE], [
            'index-widgetUtilisateur',
            'show-widgetUtilisateur',
            'edit-widgetUtilisateur',
            'update-widgetUtilisateur',
            'destroy-widgetUtilisateur',
        ]);
        $this->grantWidgetPermissions($roles[Role::APPRENANT_ROLE], [
            'index-widgetUtilisateur',
            'show-widgetUtilisateur',
            'edit-widgetUtilisateur',
            'update-widgetUtilisateur',
        ]);

        $makeFormateur = function (string $suffix) use ($uid, $roles): array {
            $user = User::create([
                'name' => "Formateur{$suffix} {$uid}",
                'email' => "f{$suffix}." . strtolower($uid) . '@example.test',
                'password' => Hash::make('password'),
                'reference' => "USR-F{$suffix}-{$uid}",
                'must_change_password' => false,
            ]);
            $user->assignRole($roles[Role::FORMATEUR_ROLE]);
            $formateur = Formateur::create([
                'matricule' => "MAT-F{$suffix}-{$uid}",
                'nom' => 'Formateur',
                'prenom' => "{$suffix} {$uid}",
                'user_id' => $user->id,
                'reference' => "REF-F{$suffix}-{$uid}",
            ]);

            return ['user' => $user, 'model' => $formateur];
        };

        $f1 = $makeFormateur('1');
        $f2 = $makeFormateur('2');

        $g1 = Groupe::create([
            'code' => 'G1-' . $uid,
            'nom' => 'Groupe Un ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'G1-' . $uid,
        ]);
        $g2 = Groupe::create([
            'code' => 'G2-' . $uid,
            'nom' => 'Groupe Deux ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'G2-' . $uid,
        ]);

        $f1['model']->groupes()->attach([$g1->id]);
        $f2['model']->groupes()->attach([$g2->id]);

        $makeApprenant = function (string $suffix, Groupe $groupe) use ($uid, $roles): array {
            $user = User::create([
                'name' => "App{$suffix} {$uid}",
                'email' => "app{$suffix}." . strtolower($uid) . '@example.test',
                'password' => Hash::make('password'),
                'reference' => "USR-A{$suffix}-{$uid}",
                'must_change_password' => false,
            ]);
            $user->assignRole($roles[Role::APPRENANT_ROLE]);
            $apprenant = Apprenant::create([
                'nom' => 'Apprenant',
                'prenom' => "P{$suffix} {$uid}",
                'prenom_arab' => 'اسم',
                'nom_arab' => 'نسب',
                'tele_num' => '06000000' . str_pad((string) random_int(10, 99), 2, '0', STR_PAD_LEFT),
                'matricule' => "MAT-A{$suffix}-{$uid}",
                'sexe' => 'M',
                'actif' => true,
                'user_id' => $user->id,
                'reference' => "REF-A{$suffix}-{$uid}",
            ]);
            $groupe->apprenants()->attach($apprenant->id);

            return ['user' => $user, 'model' => $apprenant];
        };

        $app1 = $makeApprenant('1', $g1);
        $app2 = $makeApprenant('2', $g2);

        Auth::login($f1['user']);

        $makeProjet = function (string $suffix, Formateur $formateur, Groupe $groupe) use ($uid, $filiere): Projet {
            return Projet::create([
                'titre' => "Projet {$suffix} {$uid}",
                'travail_a_faire' => "Travail {$suffix}",
                'critere_de_travail' => 'Critères',
                'nombre_jour' => 5,
                'formateur_id' => $formateur->id,
                'filiere_id' => $filiere->id,
                'groupe_id' => $groupe->id,
                'reference' => "PRJ{$suffix}-{$uid}",
            ]);
        };

        $p1 = $makeProjet('Un', $f1['model'], $g1);
        $p2 = $makeProjet('Deux', $f1['model'], $g1);
        $pOther = $makeProjet('Autre', $f2['model'], $g2);

        $aff1 = AffectationProjet::create([
            'projet_id' => $p1->id,
            'groupe_id' => $g1->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(5)->toDateString(),
            'date_fin' => now()->addDays(5)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF1-' . $uid,
        ]);
        $aff2 = AffectationProjet::create([
            'projet_id' => $p2->id,
            'groupe_id' => $g1->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(2)->toDateString(),
            'date_fin' => now()->addDays(10)->toDateString(),
            'seuil_live_coding' => 60,
            'reference' => 'AFF2-' . $uid,
        ]);

        $etatRp = EtatsRealisationProjet::firstOrCreate(
            ['code' => 'IN_PROGRESS'],
            ['ordre' => 2, 'titre' => 'En cours', 'reference' => 'IN_PROGRESS', 'sys_color_id' => $sysColor->id]
        );

        foreach ([$aff1, $aff2] as $idx => $aff) {
            RealisationProjet::firstOrCreate(
                ['affectation_projet_id' => $aff->id, 'apprenant_id' => $app1['model']->id],
                ['etats_realisation_projet_id' => $etatRp->id, 'date_debut' => now()->subDays(3)->toDateString(), 'reference' => "RP-{$idx}-{$uid}"]
            );
        }

        app(WidgetService::class)->syncFromRegistry();

        $projetsWidget = Widget::where('reference', 'ProjetsEnCoursWidget')->firstOrFail();
        $tachesWidget = Widget::where('reference', 'TachesEnCoursWidget')->firstOrFail();
        foreach ([$projetsWidget, $tachesWidget] as $w) {
            $w->update(['is_active' => true]);
            if (!$w->roles()->where('roles.id', $roles[Role::APPRENANT_ROLE]->id)->exists()) {
                $w->roles()->attach($roles[Role::APPRENANT_ROLE]->id);
            }
        }

        $controlWidget = Widget::where('reference', 'ControleTableauBordApprenantWidget')->firstOrFail();
        $controlWidget->update(['is_active' => true]);
        if (!$controlWidget->roles()->where('roles.id', $roles[Role::FORMATEUR_ROLE]->id)->exists()) {
            $controlWidget->roles()->attach($roles[Role::FORMATEUR_ROLE]->id);
        }

        return compact('uid', 'f1', 'f2', 'g1', 'g2', 'app1', 'app2', 'p1', 'p2', 'pOther', 'projetsWidget', 'tachesWidget', 'controlWidget');
    }

    public function test_formateur_config_page_and_rbac_constraints(): void
    {
        $ctx = $this->seedContext();

        // Page dédiée accessible au formateur pour son groupe
        $this->actingAs($ctx['f1']['user'])
            ->get(route('widgetUtilisateurs.groupeDashboard.index', ['groupe_id' => $ctx['g1']->id]))
            ->assertOk()
            ->assertSee('Paramétrage — Tableau de bord des Apprenants')
            ->assertSee($ctx['g1']->code);

        // Apprenant interdit
        $this->actingAs($ctx['app1']['user'])
            ->get(route('widgetUtilisateurs.groupeDashboard.index'))
            ->assertForbidden();

        $this->actingAs($ctx['app1']['user'])
            ->postJson(route('widgetUtilisateurs.groupeDashboard.projetActif'), [
                'groupe_id' => $ctx['g1']->id,
                'projet_id' => $ctx['p1']->id,
            ])
            ->assertForbidden();

        // Formateur 1 ne peut pas configurer le groupe de Formateur 2
        $this->actingAs($ctx['f1']['user'])
            ->postJson(route('widgetUtilisateurs.groupeDashboard.projetActif'), [
                'groupe_id' => $ctx['g2']->id,
                'projet_id' => $ctx['pOther']->id,
            ])
            ->assertForbidden();

        // Projet non affecté au groupe refusé (422)
        $this->actingAs($ctx['f1']['user'])
            ->postJson(route('widgetUtilisateurs.groupeDashboard.projetActif'), [
                'groupe_id' => $ctx['g1']->id,
                'projet_id' => $ctx['pOther']->id,
            ])
            ->assertStatus(422);

        // Projet affecté accepté
        $this->actingAs($ctx['f1']['user'])
            ->postJson(route('widgetUtilisateurs.groupeDashboard.projetActif'), [
                'groupe_id' => $ctx['g1']->id,
                'projet_id' => $ctx['p1']->id,
            ])
            ->assertOk()
            ->assertJsonPath('summary.projet_actif_id', $ctx['p1']->id);
    }

    public function test_apprenant_always_opens_on_default_active_project_and_can_override_temporarily(): void
    {
        $ctx = $this->seedContext();

        GroupeDashboardConfig::create([
            'groupe_id' => $ctx['g1']->id,
            'projet_actif_id' => $ctx['p1']->id,
            'updated_by_user_id' => $ctx['f1']['user']->id,
        ]);

        // Simuler un ancien filtre projet_id épinglé dans UserModelFilter
        UserModelFilter::create([
            'user_id' => $ctx['app1']['user']->id,
            'model_name' => 'widgetUtilisateur',
            'context_key' => 'widgetUtilisateur',
            'filters' => ['projet_id' => (string) $ctx['p2']->id],
        ]);

        // 1. Accès neuf -> revient sur p1 (Projet Actif du formateur), jamais sur p2 épinglé
        $freshHtml = $this->actingAs($ctx['app1']['user'])
            ->get('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('"projet_id":"' . $ctx['p1']->id . '"', $freshHtml);
        $this->assertStringContainsString('"defaultProjetId":"' . $ctx['p1']->id . '"', $freshHtml);
        $this->assertStringContainsString('"nonPinnedFilterFields":["apprenant_id","projet_id"]', $freshHtml);

        // 2. Changement temporaire vers p2
        $overrideJson = $this->actingAs($ctx['app1']['user'])
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs?projet_id=' . $ctx['p2']->id)
            ->assertOk();
        $projetsOverride = collect($overrideJson->json('data'))->firstWhere('widget_key', 'ProjetsEnCoursWidget');
        $this->assertStringContainsString($ctx['p2']->titre, $projetsOverride['widget_html']);
        $this->assertStringNotContainsString($ctx['p1']->titre, $projetsOverride['widget_html']);

        // 3. Suppression du filtre (projet_id vide) -> vision globale (p1 et p2)
        $globalJson = $this->actingAs($ctx['app1']['user'])
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs?projet_id=')
            ->assertOk();
        $projetsGlobal = collect($globalJson->json('data'))->firstWhere('widget_key', 'ProjetsEnCoursWidget');
        $this->assertStringContainsString($ctx['p1']->titre, $projetsGlobal['widget_html']);
        $this->assertStringContainsString($ctx['p2']->titre, $projetsGlobal['widget_html']);

        // 4. Mode Aperçu Formateur -> s'ouvre aussi sur le Projet Actif p1
        $previewHtml = $this->actingAs($ctx['f1']['user'])
            ->get('/admin/PkgWidgets/widgetUtilisateurs?apprenant_id=' . $ctx['app1']['model']->id)
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('"projet_id":"' . $ctx['p1']->id . '"', $previewHtml);
    }

    public function test_widget_active_and_obligatoire_rules_are_enforced(): void
    {
        $ctx = $this->seedContext();

        // L'apprenant avait masqué ProjetsEnCoursWidget
        WidgetUtilisateur::create([
            'user_id' => $ctx['app1']['user']->id,
            'widget_id' => $ctx['projetsWidget']->id,
            'ordre' => 1,
            'visible' => false,
            'reference' => 'WU-HIDE-' . $ctx['uid'],
        ]);

        // Formateur marque ProjetsEnCoursWidget comme Obligatoire et désactive TachesEnCoursWidget
        $this->actingAs($ctx['f1']['user'])
            ->postJson(route('widgetUtilisateurs.groupeDashboard.widgetRule'), [
                'groupe_id' => $ctx['g1']->id,
                'widget_id' => $ctx['projetsWidget']->id,
                'is_active' => false,
                'is_obligatoire' => true,
            ])
            ->assertOk()
            ->assertJsonPath('rule.is_active', true)
            ->assertJsonPath('rule.is_obligatoire', true);

        $this->actingAs($ctx['f1']['user'])
            ->postJson(route('widgetUtilisateurs.groupeDashboard.widgetRule'), [
                'groupe_id' => $ctx['g1']->id,
                'widget_id' => $ctx['tachesWidget']->id,
                'is_active' => false,
            ])
            ->assertOk()
            ->assertJsonPath('rule.is_active', false)
            ->assertJsonPath('rule.is_obligatoire', false);

        // Apprenant 1 : ProjetsEnCoursWidget forcé visible & obligatoire, TachesEnCoursWidget absent
        $res = $this->actingAs($ctx['app1']['user'])
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk();

        $items = collect($res->json('data'));
        $projetsItem = $items->firstWhere('widget_key', 'ProjetsEnCoursWidget');
        $this->assertNotNull($projetsItem);
        $this->assertTrue($projetsItem['visible']);
        $this->assertTrue($projetsItem['is_obligatoire']);
        $this->assertNull($items->firstWhere('widget_key', 'TachesEnCoursWidget'));
        $this->assertNotContains($ctx['projetsWidget']->id, collect($res->json('hiddenWidgets'))->pluck('widget_id')->all());

        // Tentative manuelle de masquer un widget obligatoire -> 422
        $this->actingAs($ctx['app1']['user'])
            ->postJson(route('widgetUtilisateurs.savePreference'), [
                'widget_id' => $ctx['projetsWidget']->id,
                'visible' => false,
            ])
            ->assertStatus(422);

        // Apprenant 2 (autre groupe sans règle) voit toujours TachesEnCoursWidget
        $resApp2 = $this->actingAs($ctx['app2']['user'])
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk();
        $this->assertNotNull(collect($resApp2->json('data'))->firstWhere('widget_key', 'TachesEnCoursWidget'));
    }

    public function test_synthetic_control_widget_renders_select_and_quick_links_for_formateur(): void
    {
        $ctx = $this->seedContext();

        $res = $this->actingAs($ctx['f1']['user'])
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs')
            ->assertOk();

        $controlItem = collect($res->json('data'))->firstWhere('widget_key', 'ControleTableauBordApprenantWidget');
        $this->assertNotNull($controlItem);
        $html = $controlItem['widget_html'];
        $this->assertStringContainsString($ctx['g1']->code, $html);
        $this->assertStringContainsString('data-widget-select-url=', $html);
        $this->assertStringContainsString('Paramétrer', $html);
        $this->assertStringContainsString('Aperçu', $html);
        $this->assertStringContainsString('Filtrer', $html);
        $this->assertStringNotContainsString($ctx['g2']->code, $html);
    }
}
