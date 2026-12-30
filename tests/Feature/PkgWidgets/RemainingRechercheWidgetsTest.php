<?php

namespace Tests\Feature\PkgWidgets;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprentissage\Models\EtatRealisationMicroCompetence;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgApprentissage\Models\RealisationMicroCompetence;
use Modules\PkgApprentissage\Models\RealisationModule;
use Modules\PkgAutorisation\Database\Seeders\DefaultChercheurPermission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\Competence;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\Module;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\PhaseEvaluation;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTacheService;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgSessions\Models\AlignementUa;
use Modules\PkgSessions\Models\SessionFormation;
use Modules\PkgSessions\Models\UniteApprentissage;
use Modules\PkgTableauBord\Models\SuiviAccompagnement;
use Modules\PkgTableauBord\Services\LogActiviteFormateurService;
use Modules\PkgTableauBord\Services\SuiviAccompagnementService;
use Modules\PkgWidgets\Enums\WidgetEtatEnum;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Widgets\Recherche\ChargeLogistiqueRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\CouvertureCompetencesRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\FileAttenteRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\InterventionRemediationRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\PlanificationUaRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\RevisionRechercheWidget;
use Modules\PkgWidgets\Widgets\Recherche\TrvsRechercheWidget;
use Modules\PkgWidgets\Widgets\WidgetFilterContext;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Tests\TestCase;

class RemainingRechercheWidgetsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('widgets') || !Schema::hasTable('affectation_projets') || !Schema::hasTable('realisation_taches')) {
            $this->markTestSkipped('Base de test non migrée pour PkgWidgets / PkgRealisationTache.');
        }
    }

    private function seedScenario(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $sysColor = SysColor::firstOrCreate(['reference' => 'indigo'], ['name' => 'Indigo', 'hex' => '#6610f2']);

        (new DefaultChercheurPermission())->run();
        $roleChercheur = Role::where('name', Role::CHERCHEUR_ROLE)->firstOrFail();

        $userChercheur = User::create([
            'name' => 'Chercheur ' . $uid,
            'email' => 'ch.rem.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-CH-' . $uid,
            'must_change_password' => false,
        ]);
        $userChercheur->assignRole($roleChercheur);

        $userFormateur = User::create([
            'name' => 'Formateur ' . $uid,
            'email' => 'frm.rem.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FRM-' . $uid,
            'must_change_password' => false,
        ]);
        $formateur = Formateur::create([
            'matricule' => 'MAT-FRM-' . $uid,
            'nom' => 'FormateurSecret',
            'prenom' => 'Prof ' . $uid,
            'user_id' => $userFormateur->id,
            'reference' => 'FRM-' . $uid,
        ]);

        Auth::setUser($userFormateur);

        $filiere = Filiere::create(['code' => 'FIL-' . $uid, 'nom' => 'Filière ' . $uid, 'reference' => 'FIL-' . $uid]);
        $groupe1 = Groupe::create(['code' => 'G1-' . $uid, 'nom' => 'Groupe 1 ' . $uid, 'filiere_id' => $filiere->id, 'annee_formation_id' => $annee->id, 'reference' => 'G1-' . $uid]);
        $groupe2 = Groupe::create(['code' => 'G2-' . $uid, 'nom' => 'Groupe 2 ' . $uid, 'filiere_id' => $filiere->id, 'annee_formation_id' => $annee->id, 'reference' => 'G2-' . $uid]);

        $apprenants = [];
        foreach ([1, 2] as $i) {
            $u = User::create([
                'name' => "ApprSecret{$i} {$uid}",
                'email' => "appr{$i}.rem." . strtolower($uid) . '@example.test',
                'password' => Hash::make('password'),
                'reference' => "USR-RA{$i}-" . $uid,
                'must_change_password' => false,
            ]);
            $apprenants[$i] = Apprenant::create([
                'nom' => "NomSecretR{$i}",
                'prenom' => "PrenomSecretR{$i}",
                'prenom_arab' => 'اسم',
                'nom_arab' => 'نسب',
                'tele_num' => '060000020' . $i,
                'matricule' => "MAT-RSEC-{$i}-" . $uid,
                'sexe' => 'M',
                'actif' => true,
                'user_id' => $u->id,
                'groupe_id' => $i === 1 ? $groupe1->id : $groupe2->id,
                'reference' => "RAPPR-{$i}-" . $uid,
            ]);
        }

        $session1 = SessionFormation::create([
            'titre' => 'Session ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'SF-' . $uid,
        ]);
        $projet = Projet::create([
            'titre' => 'Projet Sprint ' . $uid,
            'travail_a_faire' => 'Travail test',
            'critere_de_travail' => 'Critères test',
            'groupe_id' => $groupe1->id,
            'formateur_id' => $formateur->id,
            'filiere_id' => $filiere->id,
            'session_formation_id' => $session1->id,
            'is_session_formation' => true,
            'reference' => 'PRJ-REM-' . $uid,
        ]);

        $aff1 = AffectationProjet::create(['projet_id' => $projet->id, 'groupe_id' => $groupe1->id, 'annee_formation_id' => $annee->id, 'date_debut' => '2026-12-01', 'date_fin' => '2026-12-15', 'reference' => 'AF1-' . $uid]);
        $aff2 = AffectationProjet::create(['projet_id' => $projet->id, 'groupe_id' => $groupe2->id, 'annee_formation_id' => $annee->id, 'date_debut' => '2026-12-05', 'date_fin' => '2026-12-20', 'reference' => 'AF2-' . $uid]);

        $etatDone = EtatsRealisationProjet::firstOrCreate(['code' => 'DONE'], ['titre' => 'Validé', 'reference' => 'DONE']);
        $etatTodo = EtatsRealisationProjet::firstOrCreate(['code' => 'TODO'], ['titre' => 'À faire', 'reference' => 'TODO']);

        $rp1 = RealisationProjet::create(['affectation_projet_id' => $aff1->id, 'apprenant_id' => $apprenants[1]->id, 'etats_realisation_projet_id' => $etatDone->id, 'reference' => 'RRP1-' . $uid]);
        $rp2 = RealisationProjet::create(['affectation_projet_id' => $aff2->id, 'apprenant_id' => $apprenants[2]->id, 'etats_realisation_projet_id' => $etatTodo->id, 'reference' => 'RRP2-' . $uid]);

        $phaseN2 = PhaseEvaluation::firstOrCreate(['code' => 'N2'], ['libelle' => 'Prototype N2', 'reference' => 'N2']);
        $tacheN2 = Tache::create(['titre' => 'Prototype N2 ' . $uid, 'projet_id' => $projet->id, 'phase_evaluation_id' => $phaseN2->id, 'reference' => 'RTCH-' . $uid]);
        $wfReady = WorkflowTache::firstOrCreate(['code' => 'READY_FOR_LIVE_CODING'], ['titre' => 'Prêt', 'reference' => 'READY_FOR_LIVE_CODING']);
        $etatReady = EtatRealisationTache::firstOrCreate(['workflow_tache_id' => $wfReady->id, 'formateur_id' => $formateur->id], ['nom' => 'Prêt LC', 'sys_color_id' => $sysColor->id, 'reference' => 'ERT-RD-' . $uid]);

        $rt1 = RealisationTache::create(['realisation_projet_id' => $rp1->id, 'tache_id' => $tacheN2->id, 'etat_realisation_tache_id' => $etatReady->id, 'cache_nombre_revisions' => 2, 'cache_delai_attente_minutes' => 20, 'cache_date_entree_file' => Carbon::now()->subMinutes(15), 'reference' => 'RRT1-' . $uid]);
        RealisationTache::create(['realisation_projet_id' => $rp2->id, 'tache_id' => $tacheN2->id, 'etat_realisation_tache_id' => $etatReady->id, 'cache_nombre_revisions' => 0, 'cache_date_entree_file' => Carbon::now()->subMinutes(10), 'reference' => 'RRT2-' . $uid]);

        SuiviAccompagnement::create(['realisation_tache_id' => $rt1->id, 'formateur_id' => $formateur->id, 'type_remediation' => 'ATELIER', 'diagnostic' => 'Blocage test', 'est_traite' => true, 'traite_le' => now(), 'reference' => 'SA-' . $uid]);

        $module = Module::create(['code' => 'M-' . $uid, 'nom' => 'Module ' . $uid, 'filiere_id' => $filiere->id, 'reference' => 'MOD-' . $uid]);
        $comp = Competence::create(['code' => 'C-' . $uid, 'nom' => 'Comp ' . $uid, 'module_id' => $module->id, 'reference' => 'COMP-' . $uid]);
        $mc = MicroCompetence::create(['code' => 'MC-' . $uid, 'titre' => 'MC ' . $uid, 'competence_id' => $comp->id, 'ordre' => 1, 'reference' => 'MC-' . $uid]);
        $ua = UniteApprentissage::create(['code' => 'UA-' . $uid, 'nom' => 'UA ' . $uid, 'micro_competence_id' => $mc->id, 'ordre' => 1, 'reference' => 'UA-' . $uid]);
        AlignementUa::create(['session_formation_id' => $session1->id, 'unite_apprentissage_id' => $ua->id, 'ordre' => 1, 'reference' => 'ALU-' . $uid]);

        $etatMcDone = EtatRealisationMicroCompetence::firstOrCreate(['code' => 'DONE'], ['nom' => 'Validé', 'reference' => 'DONE']);
        $rm1 = RealisationModule::create(['apprenant_id' => $apprenants[1]->id, 'module_id' => $module->id, 'reference' => 'RRM-' . $uid]);
        $rc1 = RealisationCompetence::create(['apprenant_id' => $apprenants[1]->id, 'realisation_module_id' => $rm1->id, 'competence_id' => $comp->id, 'reference' => 'RRC-' . $uid]);
        RealisationMicroCompetence::create(['apprenant_id' => $apprenants[1]->id, 'micro_competence_id' => $mc->id, 'realisation_competence_id' => $rc1->id, 'etat_realisation_micro_competence_id' => $etatMcDone->id, 'reference' => 'RRMC-' . $uid]);

        WidgetRegistry::flush();
        app(WidgetService::class)->syncFromRegistry();
        Widget::where('section', 'recherche')->get()->each(static function (Widget $w) use ($roleChercheur): void {
            $w->forceFill(['is_active' => true])->save();
            $w->roles()->sync([$roleChercheur->id]);
        });

        $roleAdmin = Role::firstOrCreate(['name' => Role::RESPONSABLE_FORMATION_ROLE, 'guard_name' => 'web'], ['reference' => Role::RESPONSABLE_FORMATION_ROLE]);
        $userAdmin = User::create([
            'name' => 'Admin ' . $uid,
            'email' => 'adm.rem.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-RADM-' . $uid,
            'must_change_password' => false,
        ]);
        $userAdmin->assignRole($roleAdmin);

        return compact('userChercheur', 'userAdmin', 'filiere', 'projet');
    }

    public function test_all_seven_remaining_widgets_render_clean_titles_highlights_and_anonymized_details(): void
    {
        $ctx = $this->seedScenario();
        $filterContext = WidgetFilterContext::fromRequest($ctx['userChercheur'], ['projet_id' => $ctx['projet']->id]);

        $expectedWidgets = [
            RevisionRechercheWidget::class => 'Fréquence des révisions',
            ChargeLogistiqueRechercheWidget::class => 'Charge de préparation et suivi',
            FileAttenteRechercheWidget::class => 'Attente avant passage Live Coding',
            InterventionRemediationRechercheWidget::class => 'Autonomie et remédiations',
            TrvsRechercheWidget::class => 'Validation des sprints',
            CouvertureCompetencesRechercheWidget::class => 'Couverture des compétences',
            PlanificationUaRechercheWidget::class => 'Planification des unités d\'apprentissage',
        ];

        foreach ($expectedWidgets as $class => $expectedName) {
            $widget = app($class);
            $this->assertSame($expectedName, $widget->defaultName());
            $this->assertStringNotContainsString('IND-', $widget->defaultName());

            $widget->setFilterContext($filterContext);
            $res = $widget->getData($ctx['userChercheur']);
            $widget->setFilterContext(null);

            $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat, "{$class} doit être DISPONIBLE.");
            $this->assertArrayHasKey('highlight_tone', $res->payload);
            $this->assertArrayHasKey('highlight_title', $res->payload);
            $this->assertSame(WidgetEtatEnum::ACCES_INTERDIT, $widget->getData($ctx['userAdmin'])->etat);
        }

        // Anonymisation stricte sur Charge et File d'attente (zéro id exposé)
        $charge = app(LogActiviteFormateurService::class)->getWidgetChargeLogistiqueDetail(['projet_id' => $ctx['projet']->id], true);
        $this->assertArrayNotHasKey('formateur_id', $charge['benchmark'][0]);
        $this->assertSame('Formateur #1', $charge['benchmark'][0]['formateur_nom']);

        $intervention = app(SuiviAccompagnementService::class)->getWidgetInterventionDetail(['projet_id' => $ctx['projet']->id], true);
        $this->assertArrayNotHasKey('id', $intervention['remediations_list'][0]);

        $detailRoutes = [
            'admin.PkgTableauBord.indicateurs.revisions' => 'Fréquence des révisions',
            'admin.PkgTableauBord.indicateurs.charge-logistique' => 'Charge de préparation et suivi',
            'admin.PkgTableauBord.indicateurs.file-attente' => 'Attente avant passage Live Coding',
            'admin.PkgTableauBord.indicateurs.intervention' => 'Autonomie et remédiations',
            'admin.PkgTableauBord.indicateurs.trvs' => 'Validation des sprints',
            'admin.PkgTableauBord.indicateurs.couverture' => 'Couverture des compétences',
            'admin.PkgTableauBord.indicateurs.tcp-ua' => 'Planification des unités d&#039;apprentissage',
        ];

        foreach ($detailRoutes as $routeName => $expectedTitle) {
            $url = route($routeName, ['projet_id' => $ctx['projet']->id, 'from' => 'chercheur', 'modal' => 1]);
            $html = $this->actingAs($ctx['userChercheur'])->get($url)->assertOk()->getContent();
            $this->assertStringContainsString($expectedTitle, $html);
            $this->assertStringNotContainsString('IND-10', $html);
            $this->assertStringNotContainsString('NomSecretR', $html);
            $this->assertStringNotContainsString('FormateurSecret', $html);

            $this->actingAs($ctx['userAdmin'])->get(route($routeName, ['projet_id' => $ctx['projet']->id]))->assertStatus(403);
        }

        // Même si le chercheur désactive l'anonymisation, le bouton POST Appeler reste absent (lecture seule stricte)
        $this->actingAs($ctx['userChercheur'])
            ->postJson(route('widgetUtilisateurs.toggleAnonymization'), ['enabled' => false])
            ->assertOk();

        $fileAttenteUnmasked = $this->actingAs($ctx['userChercheur'])
            ->get(route('admin.PkgTableauBord.indicateurs.file-attente', ['projet_id' => $ctx['projet']->id, 'modal' => 1]))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('file-attente/appeler', $fileAttenteUnmasked);

        $this->actingAs($ctx['userChercheur'])
            ->postJson(route('widgetUtilisateurs.toggleAnonymization'), ['enabled' => true])
            ->assertOk();
    }
}
