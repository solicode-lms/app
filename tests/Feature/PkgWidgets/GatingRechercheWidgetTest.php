<?php

namespace Tests\Feature\PkgWidgets;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Database\Seeders\DefaultChercheurPermission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\PhaseEvaluation;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Models\LiveCoding;
use Modules\PkgRealisationTache\Models\RealisationTache;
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

    private function seedGatingScenario(): array
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        SysColor::firstOrCreate(['reference' => 'indigo'], ['name' => 'Indigo', 'hex' => '#6610f2']);

        (new DefaultChercheurPermission())->run();
        $roleChercheur = Role::where('name', Role::CHERCHEUR_ROLE)->firstOrFail();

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
        foreach ([1, 2, 3, 4] as $i) {
            $u = User::create([
                'name' => "SecretGating{$i} {$uid}",
                'email' => "app{$i}.gt." . strtolower($uid) . '@example.test',
                'password' => Hash::make('password'),
                'reference' => "USR-GA{$i}-" . $uid,
                'must_change_password' => false,
            ]);
            $apprenants[$i] = Apprenant::create([
                'nom' => "NomSecretG{$i}",
                'prenom' => "PrenomSecretG{$i}",
                'prenom_arab' => 'اسم',
                'nom_arab' => 'نسب',
                'tele_num' => '060000010' . $i,
                'matricule' => "MAT-GSEC-{$i}-" . $uid,
                'sexe' => 'M',
                'actif' => true,
                'user_id' => $u->id,
                'groupe_id' => $i <= 3 ? $groupe1->id : $groupe2->id,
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

        // Session 1 : 1er essai (true), 2e essai (false + date_validation), En remédiation (false + null) => 33.3% (Alerte)
        RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenants[1]->id,
            'cache_est_valide_prototype_premier_essai' => true,
            'cache_date_validation_prototype' => Carbon::parse('2026-12-15 10:00:00'),
            'cache_nombre_tentatives_prototype' => 1,
            'reference' => 'RPG1-' . $uid,
        ]);
        RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenants[2]->id,
            'cache_est_valide_prototype_premier_essai' => false,
            'cache_date_validation_prototype' => Carbon::parse('2026-12-16 11:00:00'),
            'cache_nombre_tentatives_prototype' => 2,
            'reference' => 'RPG2-' . $uid,
        ]);
        RealisationProjet::create([
            'affectation_projet_id' => $aff1->id,
            'apprenant_id' => $apprenants[3]->id,
            'cache_est_valide_prototype_premier_essai' => false,
            'cache_date_validation_prototype' => null,
            'cache_nombre_tentatives_prototype' => 1,
            'reference' => 'RPG3-' . $uid,
        ]);

        // Session 2 : Apprenant 4 non évalué (permet de vérifier la numérotation séquentielle globale #1..#4)
        $rp4 = RealisationProjet::create([
            'affectation_projet_id' => $aff2->id,
            'apprenant_id' => $apprenants[4]->id,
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

        return compact('uid', 'userChercheur', 'userAdmin', 'filiere', 'groupe1', 'groupe2', 'projet', 'rp4');
    }

    public function test_gating_widget_computes_three_tiers_anonymizes_strictly_and_renders_modal_fragment(): void
    {
        $ctx = $this->seedGatingScenario();
        $filterContext = WidgetFilterContext::fromRequest($ctx['userChercheur'], [
            'projet_id' => $ctx['projet']->id,
        ]);

        /** @var GatingRechercheWidget $widget */
        $widget = app(GatingRechercheWidget::class);
        $widget->setFilterContext($filterContext);
        $res = $widget->getData($ctx['userChercheur']);
        $widget->setFilterContext(null);

        $this->assertSame(WidgetEtatEnum::DISPONIBLE, $res->etat);
        $this->assertSame('33.3%', $res->payload['display']);
        $this->assertSame('Alerte', $res->payload['highlight']);
        $this->assertSame('danger', $res->payload['highlight_tone']);
        $this->assertStringContainsString('Seuils cibles', $res->payload['highlight_title']);
        $this->assertSame('Validation Prototype (1er essai)', $widget->defaultName());
        $this->assertStringNotContainsString('IND-101', $widget->defaultName());

        // Détail anonymisé : zéro id/matricule et numérotation globale séquentielle #1..#4
        $detail = app(RealisationProjetService::class)->getWidgetGatingDetail(
            ['projet_id' => $ctx['projet']->id],
            true
        );
        $this->assertSame(4, $detail['counts']['total_apprenants']);
        $this->assertSame(3, $detail['counts']['total_evalues']);
        $this->assertSame(1, $detail['counts']['valides_1er']);
        $this->assertSame(1, $detail['counts']['valides_remediation']);
        $this->assertSame(1, $detail['counts']['en_remediation']);
        $this->assertSame(1, $detail['counts']['non_evalues']);

        $noms = array_column($detail['apprenants'], 'nom_complet');
        $this->assertSame(['Apprenant #1', 'Apprenant #2', 'Apprenant #3', 'Apprenant #4'], $noms);
        foreach ($detail['apprenants'] as $row) {
            $this->assertArrayNotHasKey('id', $row);
            $this->assertArrayNotHasKey('matricule', $row);
        }

        // Page détail & fragment modal (?modal=1)
        $modalHtml = $this->actingAs($ctx['userChercheur'])
            ->get(route('admin.PkgTableauBord.indicateurs.gating', [
                'projet_id' => $ctx['projet']->id,
                'from' => 'chercheur',
                'modal' => 1,
            ]))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Validation du Prototype au 1er essai', $modalHtml);
        $this->assertStringContainsString('Pourquoi le nom des apprenants ne figure pas', $modalHtml);
        $this->assertStringContainsString('Répartition des apprenants', $modalHtml);
        $this->assertStringNotContainsString('IND-101', $modalHtml);
        $this->assertStringNotContainsString('R_gating', $modalHtml);
        $this->assertStringNotContainsString('NomSecretG', $modalHtml);
        $this->assertStringNotContainsString('MAT-GSEC-', $modalHtml);
        $this->assertStringNotContainsString('<!DOCTYPE html>', $modalHtml);

        // Admin exclu
        $this->assertSame(WidgetEtatEnum::ACCES_INTERDIT, $widget->getData($ctx['userAdmin'])->etat);
        $this->actingAs($ctx['userAdmin'])
            ->get(route('admin.PkgTableauBord.indicateurs.gating', ['projet_id' => $ctx['projet']->id]))
            ->assertStatus(403);
    }

    public function test_gating_falls_back_to_live_codings_when_cache_columns_are_null(): void
    {
        $ctx = $this->seedGatingScenario();
        $phaseN2 = PhaseEvaluation::firstOrCreate(['code' => 'N2'], ['libelle' => 'Live Coding N2', 'reference' => 'N2']);
        $tache = Tache::create([
            'titre' => 'Prototype Auth ' . $ctx['uid'],
            'projet_id' => $ctx['projet']->id,
            'phase_evaluation_id' => $phaseN2->id,
            'reference' => 'TCH-GT-' . $ctx['uid'],
        ]);
        $rt = RealisationTache::create([
            'realisation_projet_id' => $ctx['rp4']->id,
            'tache_id' => $tache->id,
            'reference' => 'RT-GT-' . $ctx['uid'],
        ]);
        LiveCoding::create([
            'realisation_tache_id' => $rt->id,
            'tentative' => 1,
            'est_valide' => true,
            'date_passage' => Carbon::parse('2026-12-20 14:00:00'),
            'reference' => 'LC-GT-' . $ctx['uid'],
        ]);

        // Simule un enregistrement historique avant synchronisation des colonnes cache
        DB::table('realisation_projets')
            ->where('id', $ctx['rp4']->id)
            ->update([
                'cache_est_valide_prototype_premier_essai' => null,
                'cache_date_validation_prototype' => null,
                'cache_nombre_tentatives_prototype' => 0,
            ]);

        $kpi = app(RealisationProjetService::class)->getWidgetGatingKpi(['groupe_id' => $ctx['groupe2']->id]);
        $detail = app(RealisationProjetService::class)->getWidgetGatingDetail(['groupe_id' => $ctx['groupe2']->id], true);

        $this->assertSame('DISPONIBLE', $kpi['etat']);
        $this->assertSame('100%', $kpi['data']['taux_gating_global_formate']);
        $this->assertSame('100%', $detail['taux_gating_formate']);
        $this->assertSame(1, $detail['counts']['valides_1er']);
    }
}
