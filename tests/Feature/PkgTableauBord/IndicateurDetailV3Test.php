<?php

namespace Tests\Feature\PkgTableauBord;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgWidgets\Models\Widget;
use Modules\PkgWidgets\Services\WidgetService;
use Modules\PkgWidgets\Widgets\WidgetRegistry;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Tests\TestCase;

class IndicateurDetailV3Test extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            if (!Schema::hasTable('widgets')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('widgets') || !Schema::hasTable('affectation_projets')) {
            $this->markTestSkipped('Base de test non migrée pour PkgTableauBord V3.');
        }
    }

    public function test_chercheur_accesses_all_9_detail_pages_in_admin_v3_anonymized_and_read_only(): void
    {
        $uid = Str::upper(Str::random(6));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $roleChercheur = Role::firstOrCreate(['name' => Role::CHERCHEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::CHERCHEUR_ROLE]);

        $userChercheur = User::create([
            'name' => 'Chercheur Detail ' . $uid,
            'email' => 'ch.detail.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-CHD-' . $uid,
            'must_change_password' => false,
        ]);
        $userChercheur->assignRole($roleChercheur);
        Auth::setUser($userChercheur);

        $filiere = Filiere::create(['code' => 'FD-' . $uid, 'nom' => 'Filière Détail ' . $uid, 'reference' => 'FD-' . $uid]);
        $groupe = Groupe::create([
            'code' => 'GD-' . $uid,
            'nom' => 'Groupe Détail ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GD-' . $uid,
        ]);
        $formateur = Formateur::create([
            'matricule' => 'MAT-FD-' . $uid,
            'nom' => 'FormateurDetail',
            'prenom' => 'Samir',
            'reference' => 'REF-FD-' . $uid,
        ]);
        $userAppr = User::create([
            'name' => 'NomPrive ' . $uid,
            'email' => 'prive.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-PR-' . $uid,
            'must_change_password' => false,
        ]);
        $apprenant = Apprenant::create([
            'nom' => 'NomConfidentiel' . $uid,
            'prenom' => 'PrenomConfidentiel' . $uid,
            'prenom_arab' => 'سر',
            'nom_arab' => 'خاص',
            'tele_num' => '0600000088',
            'sexe' => 'M',
            'actif' => true,
            'matricule' => 'MAT-CONF-' . $uid,
            'user_id' => $userAppr->id,
            'groupe_id' => $groupe->id,
            'reference' => 'REF-APC-' . $uid,
        ]);
        $projet = Projet::create([
            'titre' => 'Projet Détail ' . $uid,
            'travail_a_faire' => 'Travail Détail',
            'critere_de_travail' => 'Critères Détail',
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'filiere_id' => $filiere->id,
            'is_session_formation' => true,
            'reference' => 'PRD-' . $uid,
        ]);
        $aff = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDays(2),
            'date_fin' => now()->addDays(5),
            'reference' => 'AFFD-' . $uid,
        ]);
        $etat = EtatsRealisationProjet::firstOrCreate(
            ['code' => 'DONE'],
            ['titre' => 'Validé', 'reference' => 'DONE']
        );
        RealisationProjet::create([
            'affectation_projet_id' => $aff->id,
            'apprenant_id' => $apprenant->id,
            'etats_realisation_projet_id' => $etat->id,
            'date_debut' => now()->subDays(2),
            'cache_date_lancement' => now()->subDays(2)->setTime(9, 0),
            'cache_date_premiere_soumission' => now()->subDays(2)->setTime(9, 30),
            'reference' => 'RPD-' . $uid,
        ]);

        WidgetRegistry::flush();
        app(WidgetService::class)->syncFromRegistry();
        Widget::where('section', 'recherche')->get()->each(
            static fn (Widget $widget) => $widget->roles()->syncWithoutDetaching([$roleChercheur->id])
        );

        $this->assertFalse(Route::has('admin.PkgTableauBord.apprenant'));
        $this->assertFalse(Route::has('admin.PkgTableauBord.formateur'));
        $this->assertFalse(Route::has('admin.PkgTableauBord.responsable'));
        $this->assertFalse(Route::has('admin.PkgTableauBord.recherche'));

        $routes = [
            'admin.PkgTableauBord.indicateurs.amorcage',
            'admin.PkgTableauBord.indicateurs.gating',
            'admin.PkgTableauBord.indicateurs.revisions',
            'admin.PkgTableauBord.indicateurs.charge-logistique',
            'admin.PkgTableauBord.indicateurs.file-attente',
            'admin.PkgTableauBord.indicateurs.intervention',
            'admin.PkgTableauBord.indicateurs.trvs',
            'admin.PkgTableauBord.indicateurs.couverture',
            'admin.PkgTableauBord.indicateurs.tcp-ua',
        ];

        foreach ($routes as $routeName) {
            $response = $this->actingAs($userChercheur)->get(route($routeName, [
                'filiere_id' => $filiere->id,
                'from' => 'chercheur',
            ]));

            $response->assertOk();
            $html = $response->getContent();
            $this->assertStringContainsString('Mode Chercheur Anonymisé', $html);
            $this->assertStringContainsString('/admin/PkgWidgets/widgetUtilisateurs', $html);
            $this->assertStringNotContainsString('NomConfidentiel' . $uid, $html);
            $this->assertStringNotContainsString('PrenomConfidentiel' . $uid, $html);
            $this->assertStringNotContainsString('MAT-CONF-' . $uid, $html);
            $this->assertStringNotContainsString('tailwindcss', $html);
        }

        // Lecture seule stricte : action formateur interdite pour chercheur
        $this->actingAs($userChercheur)
            ->post(route('admin.PkgTableauBord.indicateurs.file-attente.appeler', ['id' => 1]))
            ->assertForbidden();

        // Contrôle d'accès dynamique via BDD role_widget : retirer chercheur bloque l'accès détail
        $amorcageWidget = Widget::where('reference', 'AmorcageRechercheWidget')->firstOrFail();
        $amorcageWidget->roles()->detach($roleChercheur->id);
        $this->actingAs($userChercheur)
            ->get(route('admin.PkgTableauBord.indicateurs.amorcage'))
            ->assertForbidden();
    }
}
