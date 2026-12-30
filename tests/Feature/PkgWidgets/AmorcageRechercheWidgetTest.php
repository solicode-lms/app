<?php

namespace Tests\Feature\PkgWidgets;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
use Modules\PkgAbsences\Models\EmploiTemp;
use Modules\PkgAbsences\Models\Presence;
use Modules\PkgAbsences\Models\SeanceFormation;
use Modules\PkgAbsences\Models\SeancePlanning;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Database\Seeders\DefaultChercheurPermission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Widgets\Recherche\AmorcageBenchmarkCohortesWidget;
use Modules\PkgWidgets\Widgets\Recherche\AmorcageDistributionChartWidget;
use Modules\PkgWidgets\Widgets\Recherche\AmorcageRechercheWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Tests\TestCase;

class AmorcageRechercheWidgetTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('widgets') || !Schema::hasTable('affectation_projets') || !Schema::hasTable('presences')) {
            $this->markTestSkipped('Base de test non migrée pour PkgWidgets / PkgAbsences.');
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function seedAmorcageScenario(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        SysColor::firstOrCreate(['reference' => 'indigo'], ['name' => 'Indigo', 'hex' => '#6610f2']);

        (new DefaultChercheurPermission())->run();
        $roleChercheur = Role::where('name', Role::CHERCHEUR_ROLE)->firstOrFail();

        $userChercheur = User::create([
            'name' => 'Chercheur ' . $uid,
            'email' => 'ch.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-CH-' . $uid,
            'must_change_password' => false,
        ]);
        $userChercheur->assignRole($roleChercheur);

        $userFormateur = User::create([
            'name' => 'Formateur ' . $uid,
            'email' => 'frm.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FRM-' . $uid,
            'must_change_password' => false,
        ]);
        $formateur = Formateur::create([
            'matricule' => 'MAT-FRM-' . $uid,
            'nom' => 'Formateur',
            'prenom' => 'Test ' . $uid,
            'user_id' => $userFormateur->id,
            'reference' => 'FRM-' . $uid,
        ]);

        Auth::setUser($userFormateur);

        $filiere = Filiere::create(['code' => 'FIL-' . $uid, 'nom' => 'Filière ' . $uid, 'reference' => 'FIL-' . $uid]);
        $groupe = Groupe::create([
            'code' => 'GRP-' . $uid,
            'nom' => 'Groupe ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-' . $uid,
        ]);

        $apprenants = [];
        foreach ([1, 2] as $i) {
            $u = User::create([
                'name' => "SecretApp{$i} {$uid}",
                'email' => "app{$i}." . strtolower($uid) . '@example.test',
                'password' => Hash::make('password'),
                'reference' => "USR-A{$i}-" . $uid,
                'must_change_password' => false,
            ]);
            $apprenants[$i] = Apprenant::create([
                'nom' => "NomSecret{$i}",
                'prenom' => "PrenomSecret{$i}",
                'prenom_arab' => 'اسم',
                'nom_arab' => 'نسب',
                'tele_num' => '060000000' . $i,
                'matricule' => "MAT-SEC-{$i}-" . $uid,
                'sexe' => 'M',
                'actif' => true,
                'user_id' => $u->id,
                'groupe_id' => $groupe->id,
                'reference' => "APPR-{$i}-" . $uid,
            ]);
        }

        $projet = Projet::create([
            'titre' => 'Projet Amorçage ' . $uid,
            'travail_a_faire' => 'Travail test',
            'critere_de_travail' => 'Critères test',
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'filiere_id' => $filiere->id,
            'is_session_formation' => true,
            'reference' => 'PRJ-' . $uid,
        ]);

        // date_debut sans heure (00:00:00) + cache_date_lancement nul sur l'affectation
        $launchDay = Carbon::parse('2026-12-20 00:00:00');
        $affectation = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => $launchDay->toDateString(),
            'date_fin' => $launchDay->copy()->addDays(5)->toDateString(),
            'cache_date_lancement' => null,
            'reference' => 'AFF-' . $uid,
        ]);

        // Apprenant 1 : présent dans PkgAbsences, a démarré 45 min après 09:00
        $rpPresent = RealisationProjet::create([
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $apprenants[1]->id,
            'date_debut' => $launchDay->toDateString(),
            'cache_date_lancement' => $launchDay->copy()->setTime(9, 0),
            'cache_date_premiere_soumission' => $launchDay->copy()->setTime(9, 45),
            'reference' => 'RP1-' . $uid,
        ]);

        // Apprenant 2 : absent dans PkgAbsences, a soumis le lendemain
        $rpAbsent = RealisationProjet::create([
            'affectation_projet_id' => $affectation->id,
            'apprenant_id' => $apprenants[2]->id,
            'date_debut' => $launchDay->toDateString(),
            'cache_date_lancement' => $launchDay->copy()->setTime(9, 0),
            'cache_date_premiere_soumission' => $launchDay->copy()->addDay()->setTime(10, 0),
            'reference' => 'RP2-' . $uid,
        ]);

        $emploi = EmploiTemp::create([
            'titre' => 'Emploi ' . $uid,
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-31',
            'formateur_id' => $formateur->id,
            'annee_formation_id' => $annee->id,
            'est_actif' => true,
            'reference' => 'ET-' . $uid,
        ]);
        $planning = SeancePlanning::create([
            'emploi_temps_id' => $emploi->id,
            'groupe_id' => $groupe->id,
            'jour_semaine' => (int) $launchDay->dayOfWeekIso,
            'code_seance' => 'S1',
            'est_confirmee' => true,
            'reference' => 'SP-' . $uid,
        ]);
        $seance = SeanceFormation::create([
            'seance_planning_id' => $planning->id,
            'date_seance' => $launchDay->toDateString(),
            'est_cloturee' => true,
            'reference' => 'SF-' . $uid,
        ]);
        Presence::create([
            'seance_formation_id' => $seance->id,
            'apprenant_id' => $apprenants[1]->id,
            'est_present' => true,
            'reference' => 'PR1-' . $uid,
        ]);
        Presence::create([
            'seance_formation_id' => $seance->id,
            'apprenant_id' => $apprenants[2]->id,
            'est_present' => false,
            'reference' => 'PR2-' . $uid,
        ]);

        WidgetRegistry::flush();
        app(WidgetService::class)->syncFromRegistry();
        Widget::whereIn('reference', [
            'AmorcageRechercheWidget',
            'AmorcageDistributionChartWidget',
            'AmorcageBenchmarkCohortesWidget',
        ])->get()->each(static function (Widget $widget) use ($roleChercheur): void {
            $widget->forceFill(['is_active' => true])->save();
            $widget->roles()->sync([$roleChercheur->id]);
        });

        $roleAdmin = Role::firstOrCreate(['name' => Role::RESPONSABLE_FORMATION_ROLE, 'guard_name' => 'web'], ['reference' => Role::RESPONSABLE_FORMATION_ROLE]);
        $userAdmin = User::create([
            'name' => 'Admin ' . $uid,
            'email' => 'adm.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-ADM-' . $uid,
            'must_change_password' => false,
        ]);
        $userAdmin->assignRole($roleAdmin);

        return compact('userChercheur', 'userAdmin', 'filiere', 'groupe', 'projet', 'rpPresent', 'rpAbsent');
    }

    public function test_amorcage_uses_pkg_absences_sla_tooltip_and_renders_activeui_detail_page(): void
    {
        $ctx = $this->seedAmorcageScenario();
        $filterContext = WidgetFilterContext::fromRequest($ctx['userChercheur'], [
            'projet_id' => $ctx['projet']->id,
        ]);

        /** @var AmorcageRechercheWidget $cardWidget */
        $cardWidget = app(AmorcageRechercheWidget::class);
        $cardWidget->setFilterContext($filterContext);
        $cardRes = $cardWidget->getData($ctx['userChercheur']);
        $cardWidget->setFilterContext(null);

        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $cardRes->etat);
        $this->assertSame('45 min', $cardRes->payload['display']);
        $this->assertSame('success', $cardRes->payload['highlight_tone']);
        $this->assertSame('Temps d\'amorçage', $cardWidget->defaultName());
        $this->assertStringContainsString('Délai cible recommandé', $cardRes->payload['highlight_title']);
        $this->assertStringNotContainsString('IND-100', $cardWidget->defaultName());
        $this->assertStringNotContainsString('SLA', $cardRes->payload['highlight']);
        $this->assertStringNotContainsString('PkgAbsences', (string) $cardWidget->defaultDefinitionMetier());

        $detail = app(RealisationProjetService::class)->getWidgetAmorcageDetail(
            ['projet_id' => $ctx['projet']->id],
            true
        );
        $this->assertSame('pkg_absences', $detail['presence_source']);
        $this->assertSame(1, $detail['tranches']['eclair']);
        $this->assertSame(1, $detail['tranches']['absence']);
        $this->assertArrayNotHasKey('id', $detail['apprenants'][0]);
        $this->assertArrayNotHasKey('matricule', $detail['apprenants'][0]);

        // Rendu des 2 nouveaux widgets (CHART et TABLE)
        /** @var AmorcageDistributionChartWidget $chartWidget */
        $chartWidget = app(AmorcageDistributionChartWidget::class);
        $chartWidget->setFilterContext($filterContext);
        $chartRes = $chartWidget->getData($ctx['userChercheur']);
        $chartWidget->setFilterContext(null);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $chartRes->etat);
        $this->assertCount(5, $chartRes->payload['items']);

        /** @var AmorcageBenchmarkCohortesWidget $tableWidget */
        $tableWidget = app(AmorcageBenchmarkCohortesWidget::class);
        $tableWidget->setFilterContext($filterContext);
        $tableRes = $tableWidget->getData($ctx['userChercheur']);
        $tableWidget->setFilterContext(null);
        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $tableRes->etat);
        $this->assertCount(3, $tableRes->payload['columns']);

        // Page de détail ActiveUI sans Bootstrap 4 et avec explication d'anonymisation
        $response = $this->actingAs($ctx['userChercheur'])
            ->get(route('admin.PkgTableauBord.indicateurs.amorcage', [
                'projet_id' => $ctx['projet']->id,
                'from' => 'chercheur',
            ]));

        $response->assertOk();
        $html = $response->getContent();
        $this->assertStringContainsString('aui-table', $html);
        $this->assertStringContainsString('Pourquoi le nom des apprenants ne figure pas', $html);
        $this->assertStringContainsString('Délai cible recommandé', $html);
        $this->assertStringContainsString('feuille de présence', $html);
        $this->assertStringContainsString('Mode Chercheur Anonymisé : Activé', $html);
        $this->assertStringNotContainsString('IND-100', $html);
        $this->assertStringNotContainsString('SLA', $html);
        $this->assertStringNotContainsString('PkgAbsences', $html);
        $this->assertStringNotContainsString('small-box', $html);
        $this->assertStringNotContainsString('card-outline', $html);
        $this->assertStringNotContainsString('NomSecret1', $html);
        $this->assertStringNotContainsString('MAT-SEC-', $html);

        // Toggle Mode Chercheur Anonymisé : Désactivé puis Réactivé
        $this->actingAs($ctx['userChercheur'])
            ->postJson(route('widgetUtilisateurs.toggleAnonymization'), ['enabled' => false])
            ->assertOk()
            ->assertJsonPath('isAnonymized', false);

        $unmaskedResponse = $this->actingAs($ctx['userChercheur'])
            ->get(route('admin.PkgTableauBord.indicateurs.amorcage', [
                'projet_id' => $ctx['projet']->id,
                'from' => 'chercheur',
            ]));
        $unmaskedResponse->assertOk();
        $unmaskedHtml = $unmaskedResponse->getContent();
        $this->assertStringContainsString('Mode Chercheur Anonymisé : Désactivé', $unmaskedHtml);
        $this->assertStringContainsString('NomSecret1', $unmaskedHtml);

        $this->actingAs($ctx['userChercheur'])
            ->postJson(route('widgetUtilisateurs.toggleAnonymization'), ['enabled' => true])
            ->assertOk()
            ->assertJsonPath('isAnonymized', true);

        // Mode fragment modal Alpine (`?modal=1`) sans wrapper de page complet
        $modalResponse = $this->actingAs($ctx['userChercheur'])
            ->get(route('admin.PkgTableauBord.indicateurs.amorcage', [
                'projet_id' => $ctx['projet']->id,
                'from' => 'chercheur',
                'modal' => 1,
            ]));
        $modalResponse->assertOk();
        $modalHtml = $modalResponse->getContent();
        $this->assertStringContainsString('aui-table', $modalHtml);
        $this->assertStringContainsString('gapp-widget-detail-navigate', $modalHtml);
        $this->assertStringContainsString('Mode Chercheur Anonymisé : Activé', $modalHtml);
        $this->assertStringNotContainsString('<!DOCTYPE html>', $modalHtml);
        $this->assertStringNotContainsString('Retour Tableau de Bord', $modalHtml);

        // Le tableau de bord embarque la modale Alpine de détail et les déclencheurs sur les widgets
        $dashboardHtml = $this->actingAs($ctx['userChercheur'])
            ->get(route('dashboard.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('widget-detail-modal', $dashboardHtml);
        $this->assertStringContainsString('gapp-open-widget-detail-modal', $dashboardHtml);
        $this->assertStringContainsString('"viewType":"widgets"', $dashboardHtml);

        // Persistance du choix Vue Tableau / Vue Widgets pour le rôle chercheur
        $this->actingAs($ctx['userChercheur'])
            ->postJson(route('widgetUtilisateurs.saveDashboardSettings'), [
                'view_type' => 'table',
                'view_context' => 'dashboard',
            ])
            ->assertOk()
            ->assertJsonPath('view_type', 'table');

        $tablePersistedHtml = $this->actingAs($ctx['userChercheur'])
            ->get(route('dashboard.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('"viewType":"table"', $tablePersistedHtml);

        $this->actingAs($ctx['userChercheur'])
            ->postJson(route('widgetUtilisateurs.saveDashboardSettings'), [
                'view_type' => 'widgets',
                'view_context' => 'dashboard',
            ])
            ->assertOk()
            ->assertJsonPath('view_type', 'widgets');

        $widgetsPersistedHtml = $this->actingAs($ctx['userChercheur'])
            ->get(route('widgetUtilisateurs.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('"viewType":"widgets"', $widgetsPersistedHtml);

        // Le rôle admin ne doit pas voir les widgets de recherche ni accéder à la page détail
        $this->assertSame(WidgetEtatEnum::ACCES_INTERDIT, $cardWidget->getData($ctx['userAdmin'])->etat);
        $this->assertSame(WidgetEtatEnum::ACCES_INTERDIT, $chartWidget->getData($ctx['userAdmin'])->etat);
        $this->assertSame(WidgetEtatEnum::ACCES_INTERDIT, $tableWidget->getData($ctx['userAdmin'])->etat);
        $this->actingAs($ctx['userAdmin'])
            ->get(route('admin.PkgTableauBord.indicateurs.amorcage', ['projet_id' => $ctx['projet']->id]))
            ->assertStatus(403);
    }
}
