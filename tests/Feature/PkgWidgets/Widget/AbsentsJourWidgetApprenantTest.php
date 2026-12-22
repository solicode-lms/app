<?php

namespace Tests\Feature\PkgWidgets\Widget;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Widgets\Planning\AbsentsJourWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Tests\TestCase;

class AbsentsJourWidgetApprenantTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('widgets') || !Schema::hasTable('seance_formations')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('widgets') || !Schema::hasTable('seance_formations')) {
            $this->markTestSkipped('Base de test non migrée pour PkgWidgets / PkgAbsences.');
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedContext(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $filiere = Filiere::first() ?? Filiere::create(['code' => 'FIL-' . $uid, 'nom' => 'Filière ' . $uid, 'reference' => 'FIL-' . $uid]);
        SysColor::first() ?? SysColor::create(['name' => 'danger', 'hex' => '#dc3545', 'reference' => 'danger-' . $uid]);

        $roleApprenant = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);
        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);

        $widgetModel = Widget::where('reference', 'AbsentsJourWidget')->first();
        if ($widgetModel) {
            $widgetModel->roles()->syncWithoutDetaching([$roleApprenant->id]);
        }

        $userFormateur = User::create([
            'name' => 'Formateur ' . $uid,
            'email' => 'formateur.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F-' . $uid,
            'must_change_password' => false,
        ]);
        $userFormateur->assignRole($roleFormateur);

        $formateur = Formateur::create([
            'matricule' => 'MAT-F-' . $uid,
            'nom' => 'Benali',
            'prenom' => 'Karim ' . $uid,
            'user_id' => $userFormateur->id,
            'reference' => 'REF-F-' . $uid,
        ]);

        $groupe1 = Groupe::create([
            'code' => 'GRP1-' . $uid,
            'nom' => 'Groupe Alpha ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-G1-' . $uid,
        ]);
        $groupe2 = Groupe::create([
            'code' => 'GRP2-' . $uid,
            'nom' => 'Groupe Beta ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'REF-G2-' . $uid,
        ]);
        $formateur->groupes()->attach([$groupe1->id, $groupe2->id]);

        $apprenants = [];
        foreach ([1, 2, 3, 4, 5] as $i) {
            $u = User::create([
                'name' => "App{$i} {$uid}",
                'email' => "app{$i}." . strtolower($uid) . '@example.test',
                'password' => Hash::make('password'),
                'reference' => "USR-A{$i}-" . $uid,
                'must_change_password' => false,
            ]);
            $u->assignRole($roleApprenant);

            $a = Apprenant::create([
                'nom' => 'Etudiant',
                'prenom' => "Num{$i} " . $uid,
                'prenom_arab' => 'اسم',
                'nom_arab' => 'نسب',
                'tele_num' => '060000003' . $i,
                'matricule' => "MAT-A{$i}-" . $uid,
                'sexe' => 'M',
                'actif' => true,
                'user_id' => $u->id,
                'reference' => "REF-A{$i}-" . $uid,
            ]);

            $apprenants[$i] = ['user' => $u, 'model' => $a];
        }

        $groupe1->apprenants()->attach([
            $apprenants[1]['model']->id,
            $apprenants[2]['model']->id,
            $apprenants[3]['model']->id,
            $apprenants[4]['model']->id,
        ]);
        $groupe2->apprenants()->attach([$apprenants[5]['model']->id]);

        return compact(
            'uid',
            'annee',
            'filiere',
            'roleApprenant',
            'userFormateur',
            'formateur',
            'groupe1',
            'groupe2',
            'apprenants',
            'widgetModel'
        );
    }

    public function test_metadata_roles_and_detail_routes_for_apprenant_vs_formateur(): void
    {
        $ctx = $this->seedContext();
        $widget = app(AbsentsJourWidget::class);

        $this->assertContains(Role::APPRENANT_ROLE, $widget->defaultRoles());
        $this->assertNull($widget->defaultCrudRoute());
        $this->assertNull($widget->defaultDetailRoute($ctx['apprenants'][1]['user']));
        $this->assertSame(
            app('router')->has('presences.index') ? route('presences.index') : null,
            $widget->defaultDetailRoute($ctx['userFormateur'])
        );
        $this->assertStringContainsString('lecture seule', (string) $widget->defaultDefinitionMetier());
        $this->assertStringContainsString('lecture seule', (string) $widget->defaultFormuleLabel());
    }

    public function test_apprenant_without_profile_or_without_groupe_or_without_seance(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-07 09:30:00'));
        $widget = app(AbsentsJourWidget::class);

        $userSansProfil = User::create([
            'name' => 'SansProfil ' . $ctx['uid'],
            'email' => 'sansprofil.' . strtolower($ctx['uid']) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-SP-' . $ctx['uid'],
            'must_change_password' => false,
        ]);
        $userSansProfil->assignRole($ctx['roleApprenant']);

        $resNoProfil = $widget->getData($userSansProfil);
        $this->assertSame(WidgetEtatEnum::NON_CALCULABLE, $resNoProfil->etat);

        $userSansGroupe = User::create([
            'name' => 'SansGroupe ' . $ctx['uid'],
            'email' => 'sansgroupe.' . strtolower($ctx['uid']) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-SG-' . $ctx['uid'],
            'must_change_password' => false,
        ]);
        $userSansGroupe->assignRole($ctx['roleApprenant']);
        Apprenant::create([
            'nom' => 'Orphelin',
            'prenom' => $ctx['uid'],
            'prenom_arab' => 'اسم',
            'nom_arab' => 'نسب',
            'tele_num' => '0600000099',
            'matricule' => 'MAT-SG-' . $ctx['uid'],
            'sexe' => 'M',
            'actif' => true,
            'user_id' => $userSansGroupe->id,
            'reference' => 'REF-SG-' . $ctx['uid'],
        ]);

        $resNoGroupe = $widget->getData($userSansGroupe);
        $this->assertSame(WidgetEtatEnum::AUCUN_ENREGISTREMENT, $resNoGroupe->etat);

        $resNoSeance = $widget->getData($ctx['apprenants'][1]['user']);
        $this->assertSame(WidgetEtatEnum::AUCUN_ENREGISTREMENT, $resNoSeance->etat);
    }

    public function test_apprenant_sees_same_content_as_formateur_without_action_column_and_only_absents_after_closure(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00:00'));

        $seanceService = app(SeanceFormationService::class);
        $presenceService = app(PresenceService::class);
        $widget = app(AbsentsJourWidget::class);

        $seanceG1 = $seanceService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-07',
        ]);
        $seanceG2 = $seanceService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe2']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-07',
        ]);

        $a1 = $ctx['apprenants'][1]['model']; // ABSENT
        $a2 = $ctx['apprenants'][2]['model']; // EN_ATTENTE
        $a3 = $ctx['apprenants'][3]['model']; // PRESENT
        $a4 = $ctx['apprenants'][4]['model']; // PRESENT

        $p1 = Presence::where('seance_formation_id', $seanceG1->id)->where('apprenant_id', $a1->id)->firstOrFail();
        $p2 = Presence::where('seance_formation_id', $seanceG1->id)->where('apprenant_id', $a2->id)->firstOrFail();
        $p3 = Presence::where('seance_formation_id', $seanceG1->id)->where('apprenant_id', $a3->id)->firstOrFail();
        $p4 = Presence::where('seance_formation_id', $seanceG1->id)->where('apprenant_id', $a4->id)->firstOrFail();

        $presenceService->validerPresence($p1->id, false, $ctx['formateur']->id);
        $presenceService->validerPresence($p3->id, true, $ctx['formateur']->id);
        $presenceService->validerPresence($p4->id, true, $ctx['formateur']->id);

        $resApp = $widget->getData($ctx['apprenants'][1]['user']);
        $formCtxG1 = WidgetFilterContext::fromRequest($ctx['userFormateur'], ['groupe_id' => $ctx['groupe1']->id]);
        $resForm = $widget->getData($ctx['userFormateur'], null, $formCtxG1);

        $this->assertSame(WidgetEtatEnum::DONNEE_INCOMPLETE, $resApp->etat);
        $this->assertTrue($resApp->canRenderData());
        $this->assertStringContainsString('1 séance(s) ouverte(s)', (string) $resApp->messageEtat);

        $this->assertSame(['Séance', 'Non validés / Absents'], $resApp->payload['columns']);
        $this->assertSame(['Séance', 'Non validés / Absents', 'Action'], $resForm->payload['columns']);
        $this->assertSame($resForm->payload['indicators'], $resApp->payload['indicators']);
        $this->assertCount(1, $resApp->payload['rows']);
        $this->assertCount(2, $resApp->payload['rows'][0]);
        $this->assertSame($resForm->payload['rows'][0][1], $resApp->payload['rows'][0][1]);

        $cell1 = $resApp->payload['rows'][0][0];
        $this->assertSame($ctx['groupe1']->nom, $cell1['title']);
        $this->assertSame('S1 · Ouverte', $cell1['badges'][0]['value']);
        $this->assertArrayNotHasKey('url', $cell1['badges'][0]);
        $this->assertStringContainsString('Formateur :', $cell1['subtitle']);

        // Isolation groupe2 & lecture seule stricte dans le rendu HTML
        $widgetModel = $ctx['widgetModel'] ?? new Widget([
            'reference' => 'AbsentsJourWidget',
            'name' => $widget->defaultName(),
            'label' => $widget->defaultLabel(),
            'type' => 'table',
        ]);
        $html = $widget->render($widgetModel, null, $ctx['apprenants'][1]['user'])['html'];
        $this->assertStringContainsString($ctx['groupe1']->nom, $html);
        $this->assertStringContainsString('Formateur :', $html);
        $this->assertStringNotContainsString($ctx['groupe2']->nom, $html);
        $this->assertStringNotContainsString(route('seanceFormations.show', ['seanceFormation' => $seanceG1->id]), $html);
        $this->assertStringNotContainsString(route('seanceFormations.cloturer', ['id' => $seanceG1->id]), $html);
        $this->assertStringNotContainsString('data-widget-action-url=', $html);
        $this->assertStringNotContainsString('Voir tout', $html);

        // Séance clôturée avec 1 absent -> DISPONIBLE, affiche seulement les absents (exactement comme Formateur)
        $presenceService->validerPresence($p2->id, true, $ctx['formateur']->id);
        $seanceService->cloturerSeance($seanceG1->id);

        $resAppClosed = $widget->getData($ctx['apprenants'][1]['user']);
        $resFormClosed = $widget->getData($ctx['userFormateur'], null, $formCtxG1);

        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $resAppClosed->etat);
        $this->assertSame(['Séance', 'Non validés / Absents'], $resAppClosed->payload['columns']);
        $this->assertCount(1, $resAppClosed->payload['rows']);
        $this->assertCount(2, $resAppClosed->payload['rows'][0]);
        $this->assertSame($resFormClosed->payload['rows'][0][1], $resAppClosed->payload['rows'][0][1]);
        $this->assertCount(1, $resAppClosed->payload['rows'][0][1]['sections']);
        $this->assertSame('Absents : 1', $resAppClosed->payload['rows'][0][1]['sections'][0]['badge']['value']);

        // Séance clôturée avec 0 absent -> AUCUN_ENREGISTREMENT (exactement comme Formateur)
        $presenceService->validerPresence($p1->id, true, $ctx['formateur']->id);

        $resAppNoAbsent = $widget->getData($ctx['apprenants'][1]['user']);
        $resFormNoAbsent = $widget->getData($ctx['userFormateur'], null, $formCtxG1);
        $this->assertSame(WidgetEtatEnum::AUCUN_ENREGISTREMENT, $resAppNoAbsent->etat);
        $this->assertSame($resFormNoAbsent->etat, $resAppNoAbsent->etat);

        $this->assertNotNull($seanceG2->id);
    }

    public function test_apprenant_projet_filter_intersects_own_groups(): void
    {
        $ctx = $this->seedContext();
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:30:00'));

        $seanceService = app(SeanceFormationService::class);
        $seanceService->create([
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'code_seance' => 'S1',
            'date_seance' => '2026-12-07',
        ]);

        Auth::login($ctx['userFormateur']);
        $projetG1 = Projet::create([
            'titre' => 'Projet G1 ' . $ctx['uid'],
            'travail_a_faire' => 'Travail',
            'critere_de_travail' => 'Critères',
            'nombre_jour' => 5,
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe1']->id,
            'filiere_id' => $ctx['filiere']->id,
            'reference' => 'PRJ-G1-' . $ctx['uid'],
        ]);
        $affG1 = AffectationProjet::create([
            'projet_id' => $projetG1->id,
            'groupe_id' => $ctx['groupe1']->id,
            'annee_formation_id' => $ctx['annee']->id,
            'date_debut' => Carbon::today()->toDateString(),
            'date_fin' => Carbon::today()->addDays(5)->toDateString(),
            'reference' => 'AFF-G1-' . $ctx['uid'],
        ]);
        RealisationProjet::create([
            'date_debut' => Carbon::today()->toDateString(),
            'affectation_projet_id' => $affG1->id,
            'apprenant_id' => $ctx['apprenants'][1]['model']->id,
            'reference' => 'RP-G1-' . $ctx['uid'],
        ]);

        $projetG2 = Projet::create([
            'titre' => 'Projet G2 ' . $ctx['uid'],
            'travail_a_faire' => 'Travail',
            'critere_de_travail' => 'Critères',
            'nombre_jour' => 5,
            'formateur_id' => $ctx['formateur']->id,
            'groupe_id' => $ctx['groupe2']->id,
            'filiere_id' => $ctx['filiere']->id,
            'reference' => 'PRJ-G2-' . $ctx['uid'],
        ]);
        AffectationProjet::create([
            'projet_id' => $projetG2->id,
            'groupe_id' => $ctx['groupe2']->id,
            'annee_formation_id' => $ctx['annee']->id,
            'date_debut' => Carbon::today()->toDateString(),
            'date_fin' => Carbon::today()->addDays(5)->toDateString(),
            'reference' => 'AFF-G2-' . $ctx['uid'],
        ]);
        Auth::logout();

        $widget = app(AbsentsJourWidget::class);

        $ctxG1 = WidgetFilterContext::fromRequest($ctx['apprenants'][1]['user'], ['projet_id' => $projetG1->id]);
        $resG1 = $widget->getData($ctx['apprenants'][1]['user'], null, $ctxG1);
        $this->assertSame(WidgetEtatEnum::DONNEE_INCOMPLETE, $resG1->etat);
        $this->assertCount(1, $resG1->payload['rows']);

        $ctxG2 = WidgetFilterContext::fromRequest($ctx['apprenants'][1]['user'], ['projet_id' => $projetG2->id]);
        $resG2 = $widget->getData($ctx['apprenants'][1]['user'], null, $ctxG2);
        $this->assertSame(WidgetEtatEnum::AUCUN_ENREGISTREMENT, $resG2->etat);
    }
}
