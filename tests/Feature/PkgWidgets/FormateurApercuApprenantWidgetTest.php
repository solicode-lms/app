<?php

namespace Tests\Feature\PkgWidgets;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprentissage\Models\EtatRealisationCompetence;
use Modules\PkgApprentissage\Models\EtatRealisationModule;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgApprentissage\Models\RealisationModule;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\Competence;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Models\Module;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Models\WidgetUtilisateur;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Tests\TestCase;

class FormateurApercuApprenantWidgetTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('widgets') || !Schema::hasColumn('widgets', 'definition_metier')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('widgets') || !Schema::hasTable('workflow_taches')) {
            $this->markTestSkipped('Base de test non migrée pour PkgWidgets.');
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

        $filiere1 = Filiere::create([
            'code' => 'F1-' . $uid,
            'nom' => 'Filière Un ' . $uid,
            'reference' => 'FIL1-' . $uid,
        ]);
        $filiere2 = Filiere::create([
            'code' => 'F2-' . $uid,
            'nom' => 'Filière Deux ' . $uid,
            'reference' => 'FIL2-' . $uid,
        ]);

        $roles = [];
        foreach ([
            Role::FORMATEUR_ROLE,
            Role::APPRENANT_ROLE,
            Role::CHERCHEUR_ROLE,
            Role::ADMIN_ROLE,
        ] as $roleName) {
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
        $this->grantWidgetPermissions($roles[Role::APPRENANT_ROLE], ['index-widgetUtilisateur']);
        $this->grantWidgetPermissions($roles[Role::CHERCHEUR_ROLE], ['index-widgetUtilisateur']);
        $this->grantWidgetPermissions($roles[Role::ADMIN_ROLE], ['index-widgetUtilisateur']);

        $userFormateur1 = User::create([
            'name' => 'Formateur1 ' . $uid,
            'email' => 'f1.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F1-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur1->assignRole($roles[Role::FORMATEUR_ROLE]);
        $formateur1 = Formateur::create([
            'matricule' => 'MAT-F1-' . $uid,
            'nom' => 'Formateur',
            'prenom' => 'Un ' . $uid,
            'user_id' => $userFormateur1->id,
            'reference' => 'REF-F1-' . $uid,
        ]);

        $userFormateur2 = User::create([
            'name' => 'Formateur2 ' . $uid,
            'email' => 'f2.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F2-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur2->assignRole($roles[Role::FORMATEUR_ROLE]);
        $formateur2 = Formateur::create([
            'matricule' => 'MAT-F2-' . $uid,
            'nom' => 'Formateur',
            'prenom' => 'Deux ' . $uid,
            'user_id' => $userFormateur2->id,
            'reference' => 'REF-F2-' . $uid,
        ]);

        $userChercheur = User::create([
            'name' => 'Chercheur ' . $uid,
            'email' => 'ch.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-CH-' . $uid,
            'must_change_password' => false,
        ]);
        $userChercheur->assignRole($roles[Role::CHERCHEUR_ROLE]);

        $groupe1 = Groupe::create([
            'code' => 'GRP1-' . $uid,
            'nom' => 'Groupe Un ' . $uid,
            'filiere_id' => $filiere1->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-G1-' . $uid,
        ]);
        $groupe2 = Groupe::create([
            'code' => 'GRP2-' . $uid,
            'nom' => 'Groupe Deux ' . $uid,
            'filiere_id' => $filiere2->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-G2-' . $uid,
        ]);
        $groupe3 = Groupe::create([
            'code' => 'GRP3-' . $uid,
            'nom' => 'Groupe Autre Formateur ' . $uid,
            'filiere_id' => $filiere1->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-G3-' . $uid,
        ]);

        $formateur1->groupes()->attach([$groupe1->id, $groupe2->id]);
        $formateur2->groupes()->attach([$groupe3->id]);

        $makeApprenant = function (string $suffix, ?Groupe $groupe, bool $actif = true, bool $withUser = true) use ($uid, $roles): array {
            $user = null;
            if ($withUser) {
                $user = User::create([
                    'name' => "App{$suffix} {$uid}",
                    'email' => "app{$suffix}." . strtolower($uid) . '@example.test',
                    'password' => Hash::make('password'),
                    'reference' => "USR-A{$suffix}-" . $uid,
                    'must_change_password' => false,
                ]);
                $user->assignRole($roles[Role::APPRENANT_ROLE]);
            }

            $apprenant = Apprenant::create([
                'nom' => 'Apprenant',
                'prenom' => "P{$suffix} " . $uid,
                'prenom_arab' => 'اسم',
                'nom_arab' => 'نسب',
                'tele_num' => '06000000' . str_pad((string) random_int(10, 99), 2, '0', STR_PAD_LEFT),
                'matricule' => "MAT-A{$suffix}-" . $uid,
                'sexe' => 'M',
                'actif' => $actif,
                'user_id' => $user?->id,
                'reference' => "REF-A{$suffix}-" . $uid,
            ]);

            if ($groupe) {
                $groupe->apprenants()->attach($apprenant->id);
            }

            return ['user' => $user, 'model' => $apprenant];
        };

        $app1 = $makeApprenant('1', $groupe1, true, true);
        $app2 = $makeApprenant('2', $groupe2, true, true);
        $app3OtherFormateur = $makeApprenant('3', $groupe3, true, true);
        $appInactif = $makeApprenant('4', $groupe1, false, true);
        $appSansUser = $makeApprenant('5', $groupe1, true, false);

        Auth::login($userFormateur1);

        $projet1 = Projet::create([
            'titre' => 'Projet Un ' . $uid,
            'travail_a_faire' => 'Travail Un ' . $uid,
            'critere_de_travail' => 'Critères Un',
            'nombre_jour' => 5,
            'formateur_id' => $formateur1->id,
            'filiere_id' => $filiere1->id,
            'groupe_id' => $groupe1->id,
            'reference' => 'PRJ1-' . $uid,
        ]);
        $projet2 = Projet::create([
            'titre' => 'Projet Deux ' . $uid,
            'travail_a_faire' => 'Travail Deux ' . $uid,
            'critere_de_travail' => 'Critères Deux',
            'nombre_jour' => 5,
            'formateur_id' => $formateur1->id,
            'filiere_id' => $filiere2->id,
            'groupe_id' => $groupe2->id,
            'reference' => 'PRJ2-' . $uid,
        ]);
        $projet3 = Projet::create([
            'titre' => 'Projet Trois ' . $uid,
            'travail_a_faire' => 'Travail Trois ' . $uid,
            'critere_de_travail' => 'Critères Trois',
            'nombre_jour' => 5,
            'formateur_id' => $formateur1->id,
            'filiere_id' => $filiere1->id,
            'groupe_id' => $groupe1->id,
            'reference' => 'PRJ3-' . $uid,
        ]);

        $aff1 = AffectationProjet::create([
            'projet_id' => $projet1->id,
            'groupe_id' => $groupe1->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(5)->toDateString(),
            'date_fin' => now()->addDays(5)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF1-' . $uid,
        ]);
        $aff2 = AffectationProjet::create([
            'projet_id' => $projet2->id,
            'groupe_id' => $groupe2->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(5)->toDateString(),
            'date_fin' => now()->addDays(5)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF2-' . $uid,
        ]);
        $aff3 = AffectationProjet::create([
            'projet_id' => $projet3->id,
            'groupe_id' => $groupe1->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(5)->toDateString(),
            'date_fin' => now()->addDays(5)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF3-' . $uid,
        ]);

        $etatRp = EtatsRealisationProjet::firstOrCreate(
            ['code' => 'IN_PROGRESS'],
            ['ordre' => 2, 'titre' => 'En cours', 'reference' => 'IN_PROGRESS', 'sys_color_id' => $sysColor->id]
        );

        $rp1 = RealisationProjet::firstOrCreate(
            [
                'affectation_projet_id' => $aff1->id,
                'apprenant_id' => $app1['model']->id,
            ],
            [
                'etats_realisation_projet_id' => $etatRp->id,
                'date_debut' => now()->subDays(3)->toDateString(),
                'reference' => 'RP1-' . $uid,
            ]
        );
        $rp2 = RealisationProjet::firstOrCreate(
            [
                'affectation_projet_id' => $aff2->id,
                'apprenant_id' => $app2['model']->id,
            ],
            [
                'etats_realisation_projet_id' => $etatRp->id,
                'date_debut' => now()->subDays(3)->toDateString(),
                'reference' => 'RP2-' . $uid,
            ]
        );
        // Supprimer l'éventuelle réalisation auto-créée par l'observer sur aff3 pour app1 afin de tester la cascade
        DB::table('realisation_projets')
            ->where('affectation_projet_id', $aff3->id)
            ->where('apprenant_id', $app1['model']->id)
            ->delete();

        $wfInProgress = WorkflowTache::firstOrCreate(
            ['code' => 'IN_PROGRESS'],
            ['titre' => 'En cours', 'ordre' => 2, 'reference' => 'IN_PROGRESS', 'sys_color_id' => $sysColor->id]
        );
        $etatInProgress = EtatRealisationTache::where('workflow_tache_id', $wfInProgress->id)
            ->where('formateur_id', $formateur1->id)
            ->first() ?? EtatRealisationTache::create([
                'nom' => 'En cours',
                'workflow_tache_id' => $wfInProgress->id,
                'formateur_id' => $formateur1->id,
                'sys_color_id' => $sysColor->id,
                'reference' => 'IN_PROGRESS-F1-' . $uid,
            ]);

        $tache1 = Tache::create([
            'titre' => 'Tâche App1 ' . $uid,
            'projet_id' => $projet1->id,
            'ordre' => 1,
            'reference' => 'TCH1-' . $uid,
        ]);
        $tache2 = Tache::create([
            'titre' => 'Tâche App2 ' . $uid,
            'projet_id' => $projet2->id,
            'ordre' => 1,
            'reference' => 'TCH2-' . $uid,
        ]);

        $ta1 = TacheAffectation::create([
            'tache_id' => $tache1->id,
            'affectation_projet_id' => $aff1->id,
            'reference' => 'TA1-' . $uid,
        ]);
        $ta2 = TacheAffectation::create([
            'tache_id' => $tache2->id,
            'affectation_projet_id' => $aff2->id,
            'reference' => 'TA2-' . $uid,
        ]);

        RealisationTache::create([
            'tache_id' => $tache1->id,
            'tache_affectation_id' => $ta1->id,
            'realisation_projet_id' => $rp1->id,
            'etat_realisation_tache_id' => $etatInProgress->id,
            'reference' => 'RT1-' . $uid,
        ]);
        RealisationTache::create([
            'tache_id' => $tache2->id,
            'tache_affectation_id' => $ta2->id,
            'realisation_projet_id' => $rp2->id,
            'etat_realisation_tache_id' => $etatInProgress->id,
            'reference' => 'RT2-' . $uid,
        ]);

        $module = Module::first() ?? Module::create([
            'code' => 'MOD-' . $uid,
            'nom' => 'Module ' . $uid,
            'filiere_id' => $filiere1->id,
            'reference' => 'MOD-' . $uid,
        ]);
        $competence = Competence::create([
            'code' => 'CMP-' . $uid,
            'mini_code' => 'C1',
            'nom' => 'Compétence App1 ' . $uid,
            'module_id' => $module->id,
            'reference' => 'CMP-' . $uid,
        ]);
        $etatRm = EtatRealisationModule::first() ?? EtatRealisationModule::create([
            'code' => 'IN_PROGRESS_' . $uid,
            'nom' => 'En cours',
            'ordre' => 1,
            'sys_color_id' => $sysColor->id,
            'reference' => 'ERM-' . $uid,
        ]);
        $etatRc = EtatRealisationCompetence::first() ?? EtatRealisationCompetence::create([
            'code' => 'IN_PROGRESS_' . $uid,
            'nom' => 'En cours',
            'ordre' => 1,
            'sys_color_id' => $sysColor->id,
            'reference' => 'ERC-' . $uid,
        ]);
        $rm1 = RealisationModule::create([
            'module_id' => $module->id,
            'apprenant_id' => $app1['model']->id,
            'etat_realisation_module_id' => $etatRm->id,
            'progression_cache' => 65,
            'reference' => 'RM1-' . $uid,
        ]);
        RealisationCompetence::create([
            'competence_id' => $competence->id,
            'realisation_module_id' => $rm1->id,
            'apprenant_id' => $app1['model']->id,
            'etat_realisation_competence_id' => $etatRc->id,
            'progression_cache' => 70,
            'reference' => 'RC1-' . $uid,
        ]);

        app(WidgetService::class)->syncFromRegistry();

        $apprenantWidgetRefs = [
            'ProjetsEnCoursWidget',
            'TachesEnCoursWidget',
            'SuiviCompetencesWidget',
            'RemediationBlocageWidget',
        ];
        foreach ($apprenantWidgetRefs as $ref) {
            $w = Widget::where('reference', $ref)->firstOrFail();
            $w->update(['is_active' => true]);
            if (!$w->roles()->where('roles.id', $roles[Role::APPRENANT_ROLE]->id)->exists()) {
                $w->roles()->attach($roles[Role::APPRENANT_ROLE]->id);
            }
        }

        $formateurOnlyWidget = Widget::where('reference', 'ProjetsActifsFormateurWidget')->firstOrFail();
        $formateurOnlyWidget->update(['is_active' => true]);
        if (!$formateurOnlyWidget->roles()->where('roles.id', $roles[Role::FORMATEUR_ROLE]->id)->exists()) {
            $formateurOnlyWidget->roles()->attach($roles[Role::FORMATEUR_ROLE]->id);
        }

        return compact(
            'uid', 'roles', 'filiere1', 'filiere2', 'groupe1', 'groupe2', 'groupe3',
            'userFormateur1', 'userFormateur2', 'userChercheur',
            'app1', 'app2', 'app3OtherFormateur', 'appInactif', 'appSansUser',
            'projet1', 'projet2', 'projet3', 'tache1', 'tache2', 'competence'
        );
    }

    public function test_options_for_user_filters_apprenants_and_cascades_projets_for_formateur(): void
    {
        $ctx = $this->seedContext();

        $allOptions = WidgetFilterContext::optionsForUser($ctx['userFormateur1']);
        $this->assertTrue($allOptions['canFilterApprenant']);
        $apprenantIds = collect($allOptions['apprenants'])->pluck('id')->all();

        $this->assertContains((string) $ctx['app1']['model']->id, $apprenantIds);
        $this->assertContains((string) $ctx['app2']['model']->id, $apprenantIds);
        $this->assertNotContains((string) $ctx['app3OtherFormateur']['model']->id, $apprenantIds);
        $this->assertNotContains((string) $ctx['appInactif']['model']->id, $apprenantIds);
        $this->assertNotContains((string) $ctx['appSansUser']['model']->id, $apprenantIds);

        // Filtre par filiere1 -> uniquement app1
        $filiereOptions = WidgetFilterContext::optionsForUser($ctx['userFormateur1'], $ctx['filiere1']->id);
        $filiereAppIds = collect($filiereOptions['apprenants'])->pluck('id')->all();
        $this->assertContains((string) $ctx['app1']['model']->id, $filiereAppIds);
        $this->assertNotContains((string) $ctx['app2']['model']->id, $filiereAppIds);

        // Filtre par groupe2 -> uniquement app2
        $groupeOptions = WidgetFilterContext::optionsForUser($ctx['userFormateur1'], null, $ctx['groupe2']->id);
        $groupeAppIds = collect($groupeOptions['apprenants'])->pluck('id')->all();
        $this->assertContains((string) $ctx['app2']['model']->id, $groupeAppIds);
        $this->assertNotContains((string) $ctx['app1']['model']->id, $groupeAppIds);

        // Cascade Projets quand apprenant1 est sélectionné -> uniquement projet1 (et pas projet2 ni projet3 sans RealisationProjet)
        $appSelectedOptions = WidgetFilterContext::optionsForUser(
            $ctx['userFormateur1'],
            null,
            null,
            $ctx['app1']['model']->id
        );
        $projetIds = collect($appSelectedOptions['projets'])->pluck('id')->all();
        $this->assertContains((string) $ctx['projet1']->id, $projetIds);
        $this->assertNotContains((string) $ctx['projet2']->id, $projetIds);
        $this->assertNotContains((string) $ctx['projet3']->id, $projetIds);
    }

    public function test_options_for_user_disables_apprenant_filter_for_apprenant_and_chercheur(): void
    {
        $ctx = $this->seedContext();

        $appOptions = WidgetFilterContext::optionsForUser($ctx['app1']['user']);
        $this->assertFalse($appOptions['canFilterApprenant']);
        $this->assertSame([], $appOptions['apprenants']);

        $chercheurOptions = WidgetFilterContext::optionsForUser($ctx['userChercheur']);
        $this->assertFalse($chercheurOptions['canFilterApprenant']);
        $this->assertSame([], $chercheurOptions['apprenants']);
    }

    public function test_formateur_preview_apprenant_renders_apprenant_widgets_in_strict_readonly_mode(): void
    {
        $ctx = $this->seedContext();
        $app1Id = $ctx['app1']['model']->id;

        // Préférence enregistrée sur l'apprenant 1 pour vérifier que l'aperçu reflète sa vue
        $projetsWidget = Widget::where('reference', 'ProjetsEnCoursWidget')->firstOrFail();
        WidgetUtilisateur::create([
            'user_id' => $ctx['app1']['user']->id,
            'widget_id' => $projetsWidget->id,
            'ordre' => 1,
            'visible' => true,
            'titre' => 'Mes Projets App1 Custom',
            'reference' => 'WU-APP1-' . $ctx['uid'],
        ]);

        // 1. Vérifier JSON en mode Aperçu Apprenant
        $jsonRes = $this->actingAs($ctx['userFormateur1'])
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs?apprenant_id=' . $app1Id)
            ->assertOk()
            ->assertJsonPath('widgetViewConfig.preview.active', true)
            ->assertJsonPath('widgetViewConfig.preview.apprenant_id', (string) $app1Id)
            ->assertJsonPath('permissions.edit', false)
            ->assertJsonPath('permissions.destroy', false)
            ->assertJsonPath('permissions.delete', false)
            ->assertJsonPath('permissions.create', false)
            ->assertJsonPath('inlineFields', [])
            ->assertJsonPath('editableFields', [])
            ->assertJsonPath('permissionsByItem.update', [])
            ->assertJsonPath('permissionsByItem.delete', []);

        $items = collect($jsonRes->json('data'));
        $refs = $items->pluck('widget_key')->all();

        $this->assertContains('ProjetsEnCoursWidget', $refs);
        $this->assertContains('TachesEnCoursWidget', $refs);
        $this->assertContains('SuiviCompetencesWidget', $refs);
        $this->assertContains('RemediationBlocageWidget', $refs);
        $this->assertNotContains('ProjetsActifsFormateurWidget', $refs);

        $projetsItem = $items->firstWhere('widget_key', 'ProjetsEnCoursWidget');
        $this->assertSame('Mes Projets App1 Custom', $projetsItem['titre']);
        $this->assertStringContainsString($ctx['projet1']->titre, $projetsItem['widget_html']);
        $this->assertStringNotContainsString($ctx['projet2']->titre, $projetsItem['widget_html']);
        $this->assertStringContainsString('data-is-preview="1"', $projetsItem['widget_html']);
        $this->assertStringContainsString('data-expand-save-url=""', $projetsItem['widget_html']);
        $this->assertStringNotContainsString('@click.stop="toggleColSpan()"', $projetsItem['widget_html']);
        $this->assertStringNotContainsString('Passer à 2 colonnes', $projetsItem['widget_html']);

        $tachesItem = $items->firstWhere('widget_key', 'TachesEnCoursWidget');
        $this->assertStringContainsString($ctx['tache1']->titre, $tachesItem['widget_html']);
        $this->assertStringNotContainsString($ctx['tache2']->titre, $tachesItem['widget_html']);
        $this->assertStringContainsString('Demander aide', $tachesItem['widget_html']);
        $this->assertStringContainsString('disabled', $tachesItem['widget_html']);
        $this->assertStringContainsString('Lecture seule (Aperçu Apprenant)', $tachesItem['widget_html']);

        $compItem = $items->firstWhere('widget_key', 'SuiviCompetencesWidget');
        $this->assertStringContainsString($ctx['competence']->nom, $compItem['widget_html']);

        $remItem = $items->firstWhere('widget_key', 'RemediationBlocageWidget');
        $this->assertStringNotContainsString($ctx['tache1']->titre, $remItem['widget_html']);
        $this->assertStringContainsString("Aucune tâche en Besoin d'aide ou en Remédiation.", html_entity_decode($remItem['widget_html'], ENT_QUOTES));

        // 2. Filtre projet_id cumulable en mode Aperçu Apprenant
        $filteredOutJson = $this->actingAs($ctx['userFormateur1'])
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs?apprenant_id=' . $app1Id . '&projet_id=' . $ctx['projet3']->id)
            ->assertOk();
        $filteredProjetsItem = collect($filteredOutJson->json('data'))->firstWhere('widget_key', 'ProjetsEnCoursWidget');
        $this->assertStringNotContainsString($ctx['projet1']->titre, $filteredProjetsItem['widget_html']);

        // 3. Vérifier HTML initial : bandeau aperçu, conservation des filtres Formateur et nonPinnedFilterFields
        $html = $this->actingAs($ctx['userFormateur1'])
            ->get('/admin/PkgWidgets/widgetUtilisateurs?apprenant_id=' . $app1Id)
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('data-widget-preview-banner="1"', $html);
        $this->assertStringContainsString('Mode Aperçu Apprenant', $html);
        $this->assertStringContainsString('data-widget-exit-preview="1"', $html);
        $this->assertStringContainsString('"nonPinnedFilterFields":["apprenant_id"]', $html);
        $this->assertStringContainsString('"canFilterApprenant":true', $html);
        $this->assertStringContainsString('"canFilterFiliere":true', $html);
        $this->assertStringContainsString((string) $ctx['app1']['model']->id, $html);
    }

    public function test_rbac_isolation_prevents_unauthorized_apprenant_preview(): void
    {
        $ctx = $this->seedContext();

        // Formateur 1 ne peut pas prévisualiser l'apprenant de Formateur 2
        $resOther = $this->actingAs($ctx['userFormateur1'])
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs?apprenant_id=' . $ctx['app3OtherFormateur']['model']->id)
            ->assertOk()
            ->assertJsonPath('widgetViewConfig.preview.active', false)
            ->assertJsonPath('permissions.edit', true);
        $this->assertContains('ProjetsActifsFormateurWidget', collect($resOther->json('data'))->pluck('widget_key')->all());

        // Formateur 1 ne peut pas prévisualiser un apprenant inactif ou sans user_id
        $this->actingAs($ctx['userFormateur1'])
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs?apprenant_id=' . $ctx['appInactif']['model']->id)
            ->assertOk()
            ->assertJsonPath('widgetViewConfig.preview.active', false);

        $this->actingAs($ctx['userFormateur1'])
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs?apprenant_id=' . $ctx['appSansUser']['model']->id)
            ->assertOk()
            ->assertJsonPath('widgetViewConfig.preview.active', false);

        // Chercheur reste strictement sur son propre tableau de bord
        $this->actingAs($ctx['userChercheur'])
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs?apprenant_id=' . $ctx['app1']['model']->id)
            ->assertOk()
            ->assertJsonPath('widgetViewConfig.preview.active', false);

        // Apprenant 2 ne peut pas voir le tableau de bord de Apprenant 1
        $resApp2 = $this->actingAs($ctx['app2']['user'])
            ->getJson('/admin/PkgWidgets/widgetUtilisateurs?apprenant_id=' . $ctx['app1']['model']->id)
            ->assertOk()
            ->assertJsonPath('widgetViewConfig.preview.active', false);
        $projetsApp2 = collect($resApp2->json('data'))->firstWhere('widget_key', 'ProjetsEnCoursWidget');
        $this->assertStringContainsString($ctx['projet2']->titre, $projetsApp2['widget_html']);
        $this->assertStringNotContainsString($ctx['projet1']->titre, $projetsApp2['widget_html']);
    }
}
