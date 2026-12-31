<?php

namespace Tests\Feature\PkgWidgets\Widget;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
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
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Modules\PkgWidgets\Enums\WidgetTypeEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetActionAuthorizer;
use Modules\PkgWidgets\Widgets\SuiviTaches\LiveCodingTutorielWidget;
use Tests\TestCase;

class LiveCodingTutorielQuickActionsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('widgets') || !Schema::hasTable('workflow_taches')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('widgets') || !Schema::hasTable('workflow_taches')) {
            $this->markTestSkipped('Base de test non migrée pour PkgWidgets / PkgRealisationTache.');
        }

        WidgetActionAuthorizer::clearRouteMetaCache();
        TacheAffectationService::flushWidgetMemoCache();
    }

    private function grantPermissions(Role $role, array $abilities): void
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

    private function seedScenario(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $filiere = Filiere::first() ?? Filiere::create(['code' => 'FIL-' . $uid, 'nom' => 'Filière ' . $uid, 'reference' => 'FIL-' . $uid]);
        $sysColor = SysColor::first() ?? SysColor::create(['name' => 'purple', 'hex' => '#6f42c1', 'reference' => 'purple-' . $uid]);

        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $roleApprenant = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

        $this->grantPermissions($roleApprenant, ['edit-realisationTache']);
        $this->grantPermissions($roleFormateur, ['edit-realisationTache', 'edit-etatRealisationTache', 'edit-tacheAffectation']);

        $widgetModel = Widget::where('reference', 'LiveCodingTutorielWidget')->first();
        if ($widgetModel) {
            $widgetModel->roles()->syncWithoutDetaching([$roleFormateur->id, $roleApprenant->id]);
        } else {
            $widgetModel = new Widget([
                'reference' => 'LiveCodingTutorielWidget',
                'name' => 'Live Coding Tutoriel',
                'type' => WidgetTypeEnum::TABLE,
            ]);
        }

        $userFormateur = User::create([
            'name' => 'Formateur ' . $uid,
            'email' => 'form.lcq.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FLCQ-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur->assignRole($roleFormateur);
        $formateur = Formateur::create([
            'matricule' => 'MAT-FLCQ-' . $uid,
            'nom' => 'Form',
            'prenom' => $uid,
            'email' => $userFormateur->email,
            'user_id' => $userFormateur->id,
            'reference' => 'FRM-LCQ-' . $uid,
        ]);

        Auth::login($userFormateur);

        $groupe = Groupe::create([
            'code' => 'GLCQ-' . $uid,
            'nom' => 'Groupe ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GLCQ-' . $uid,
        ]);

        $projet = Projet::create([
            'titre' => 'Projet LCQ ' . $uid,
            'travail_a_faire' => 'Travail test',
            'critere_de_travail' => 'Critères test',
            'nombre_jour' => 5,
            'formateur_id' => $formateur->id,
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'reference' => 'PRJ-LCQ-' . $uid,
        ]);

        $aff = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDay(),
            'date_fin' => now()->addDays(5),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-LCQ-' . $uid,
        ]);

        $tache = Tache::create([
            'ordre' => 1,
            'titre' => 'Tache Tutoriel ' . $uid,
            'projet_id' => $projet->id,
            'is_live_coding_task' => true,
            'reference' => 'TCH-LCQ-' . $uid,
        ]);

        $ta = TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $aff->id,
            'seuil_live_coding' => 50,
            'reference' => 'TA-LCQ-' . $uid,
        ]);

        $etatRp = EtatsRealisationProjet::firstOrCreate(
            ['code' => 'IN_PROGRESS'],
            ['ordre' => 2, 'titre' => 'En cours', 'reference' => 'IN_PROGRESS', 'sys_color_id' => $sysColor->id]
        );

        $etats = [];
        foreach ([
            'IN_PROGRESS' => 'En cours',
            'READY_FOR_LIVE_CODING' => 'Prêt pour Live Coding',
            'IN_LIVE_CODING' => 'En Live Coding',
            'A_VALIDER_LIVE_CODING' => 'À valider Live coding',
            'APPROVED' => 'Validée',
            'VALIDE_INTERMEDIAIRE' => 'Validé intermédiaire',
        ] as $code => $titre) {
            $wf = WorkflowTache::firstOrCreate(
                ['code' => $code],
                ['titre' => $titre, 'ordre' => 1, 'reference' => $code, 'sys_color_id' => $sysColor->id]
            );
            $etats[$code] = EtatRealisationTache::firstOrCreate(
                ['workflow_tache_id' => $wf->id, 'formateur_id' => $formateur->id],
                ['nom' => $titre, 'sys_color_id' => $sysColor->id, 'reference' => $code . '-LCQ-' . $uid]
            );
        }

        $uPresenter = User::create([
            'name' => 'Presentateur ' . $uid,
            'email' => 'pres.lcq.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-PLCQ-' . $uid,
            'must_change_password' => false,
        ]);
        $uPresenter->assignRole($roleApprenant);
        $aPresenter = Apprenant::create([
            'nom' => 'Presentateur',
            'prenom' => 'LC ' . $uid,
            'prenom_arab' => 'اسم',
            'nom_arab' => 'نسب',
            'tele_num' => '0600000031',
            'matricule' => 'MAT-PLCQ-' . $uid,
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $uPresenter->id,
            'reference' => 'APP-PLCQ-' . $uid,
        ]);
        $aPresenter->groupes()->syncWithoutDetaching([$groupe->id]);

        $uFollower = User::create([
            'name' => 'Suiveur ' . $uid,
            'email' => 'suiv.lcq.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-SLCQ-' . $uid,
            'must_change_password' => false,
        ]);
        $uFollower->assignRole($roleApprenant);
        $aFollower = Apprenant::create([
            'nom' => 'Suiveur',
            'prenom' => 'LC ' . $uid,
            'prenom_arab' => 'اسم',
            'nom_arab' => 'نسب',
            'tele_num' => '0600000032',
            'matricule' => 'MAT-SLCQ-' . $uid,
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $uFollower->id,
            'reference' => 'APP-SLCQ-' . $uid,
        ]);
        $aFollower->groupes()->syncWithoutDetaching([$groupe->id]);

        $rpPresenter = RealisationProjet::create([
            'affectation_projet_id' => $aff->id,
            'apprenant_id' => $aPresenter->id,
            'etats_realisation_projet_id' => $etatRp->id,
            'date_debut' => now()->toDateString(),
            'reference' => 'RP-PLCQ-' . $uid,
        ]);
        $rpFollower = RealisationProjet::create([
            'affectation_projet_id' => $aff->id,
            'apprenant_id' => $aFollower->id,
            'etats_realisation_projet_id' => $etatRp->id,
            'date_debut' => now()->toDateString(),
            'reference' => 'RP-SLCQ-' . $uid,
        ]);

        $rtPresenter = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $rpPresenter->id,
            'etat_realisation_tache_id' => $etats['READY_FOR_LIVE_CODING']->id,
            'is_live_coding' => true,
            'reference' => 'RT-PLCQ-' . $uid,
        ]);
        $rtFollower = RealisationTache::create([
            'tache_id' => $tache->id,
            'tache_affectation_id' => $ta->id,
            'realisation_projet_id' => $rpFollower->id,
            'etat_realisation_tache_id' => $etats['IN_PROGRESS']->id,
            'reference' => 'RT-SLCQ-' . $uid,
        ]);

        return compact(
            'widgetModel',
            'userFormateur',
            'uPresenter',
            'uFollower',
            'rtPresenter',
            'rtFollower',
            'etats'
        );
    }

    public function test_presenter_sees_and_executes_commencer_and_termine_quick_actions_while_session_stays_visible_until_trainer_validation(): void
    {
        $ctx = $this->seedScenario();
        $widget = app(LiveCodingTutorielWidget::class);

        // 1. READY_FOR_LIVE_CODING : le présentateur voit "Commencer", pas "Terminé"
        $presenterHtmlReady = $widget->render($ctx['widgetModel'], null, $ctx['uPresenter']->fresh('roles', 'apprenant'))['html'];
        $this->assertStringContainsString('Commencer', $presenterHtmlReady);
        $this->assertStringNotContainsString('Terminé', $presenterHtmlReady);
        $this->assertStringNotContainsString('Valider Live Coding', $presenterHtmlReady);

        // Le suiveur et le mode aperçu ne voient aucun bouton
        $followerHtmlReady = $widget->render($ctx['widgetModel'], null, $ctx['uFollower']->fresh('roles', 'apprenant'))['html'];
        $this->assertStringNotContainsString('Commencer', $followerHtmlReady);
        $this->assertStringNotContainsString('Terminé', $followerHtmlReady);

        $previewHtml = $widget->render($ctx['widgetModel'], null, $ctx['uPresenter']->fresh('roles', 'apprenant'), null, true)['html'];
        $this->assertStringNotContainsString('Commencer', $previewHtml);

        // Un autre apprenant ne peut pas déclencher la transition (403)
        $this->actingAs($ctx['uFollower'])
            ->postJson(route('realisationTaches.changerEtatDepuisWidget', ['id' => $ctx['rtPresenter']->id]), [
                'etat_code' => 'IN_LIVE_CODING',
            ])
            ->assertForbidden();

        // Impossible de passer directement de READY_FOR_LIVE_CODING à A_VALIDER_LIVE_CODING (422)
        $this->actingAs($ctx['uPresenter'])
            ->postJson(route('realisationTaches.changerEtatDepuisWidget', ['id' => $ctx['rtPresenter']->id]), [
                'etat_code' => 'A_VALIDER_LIVE_CODING',
            ])
            ->assertStatus(422);

        // 2. Le présentateur clique sur "Commencer" -> IN_LIVE_CODING
        $this->actingAs($ctx['uPresenter'])
            ->postJson(route('realisationTaches.changerEtatDepuisWidget', ['id' => $ctx['rtPresenter']->id]), [
                'etat_code' => 'IN_LIVE_CODING',
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'workflow_code' => 'IN_LIVE_CODING',
            ]);

        $ctx['rtPresenter']->refresh();
        $this->assertSame('IN_LIVE_CODING', optional($ctx['rtPresenter']->etatRealisationTache?->workflowTache)->code);
        $this->assertTrue(
            HistoriqueRealisationTache::where('realisation_tache_id', $ctx['rtPresenter']->id)
                ->where('changement', 'like', '%En Live Coding%')
                ->exists()
        );

        // Widget affiche maintenant "Terminé" (et non "Commencer") pour le présentateur
        TacheAffectationService::flushWidgetMemoCache();
        $presenterHtmlInLc = $widget->render($ctx['widgetModel'], null, $ctx['uPresenter']->fresh('roles', 'apprenant'))['html'];
        $this->assertStringContainsString('Terminé', $presenterHtmlInLc);
        $this->assertStringNotContainsString('Commencer', $presenterHtmlInLc);

        // 3. Le présentateur clique sur "Terminé" -> A_VALIDER_LIVE_CODING
        $this->actingAs($ctx['uPresenter'])
            ->postJson(route('realisationTaches.changerEtatDepuisWidget', ['id' => $ctx['rtPresenter']->id]), [
                'etat_code' => 'A_VALIDER_LIVE_CODING',
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'workflow_code' => 'A_VALIDER_LIVE_CODING',
            ]);

        $ctx['rtPresenter']->refresh();
        $this->assertSame('A_VALIDER_LIVE_CODING', optional($ctx['rtPresenter']->etatRealisationTache?->workflowTache)->code);

        // La session reste visible dans le widget avec le statut "En validation Live coding", sans boutons apprenant
        TacheAffectationService::flushWidgetMemoCache();
        $presenterHtmlToValidate = $widget->render($ctx['widgetModel'], null, $ctx['uPresenter']->fresh('roles', 'apprenant'))['html'];
        $this->assertStringContainsString('En validation Live coding', $presenterHtmlToValidate);
        $this->assertStringNotContainsString('Commencer', $presenterHtmlToValidate);
        $this->assertStringNotContainsString('Terminé', $presenterHtmlToValidate);

        // Le formateur voit toujours la session et peut valider le Live Coding
        $formateurHtml = $widget->render($ctx['widgetModel'], null, $ctx['userFormateur']->fresh('roles', 'formateur'))['html'];
        $this->assertStringContainsString('En validation Live coding', $formateurHtml);
        $this->assertStringContainsString('Valider Live Coding', $formateurHtml);

        $this->actingAs($ctx['userFormateur'])
            ->postJson(route('realisationTaches.validerLiveCodingTutoriel', ['id' => $ctx['rtPresenter']->id]))
            ->assertOk()
            ->assertJson(['success' => true]);

        $ctx['rtPresenter']->refresh();
        $this->assertSame('APPROVED', optional($ctx['rtPresenter']->etatRealisationTache?->workflowTache)->code);
    }
}
