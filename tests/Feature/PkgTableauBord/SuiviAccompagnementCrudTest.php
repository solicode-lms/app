<?php

namespace Tests\Feature\PkgTableauBord;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgTableauBord\Models\SuiviAccompagnement;
use Modules\PkgTableauBord\Policies\SuiviAccompagnementPolicy;
use Modules\PkgTableauBord\Services\SuiviAccompagnementService;
use Tests\Concerns\InteractsWithProjetFixtures;
use Tests\TestCase;

class SuiviAccompagnementCrudTest extends TestCase
{
    use DatabaseTransactions;
    use InteractsWithProjetFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureProjetTestingTables([
            'suivi_accompagnements',
            'realisation_taches',
            'tache_affectations',
            'workflow_taches',
            'etat_realisation_taches',
        ]);
    }

    public function test_matrice_droits_formateur_admin_root_et_admin_formateur(): void
    {
        $ctx = $this->createFixture();
        $policy = new SuiviAccompagnementPolicy();
        $service = app(SuiviAccompagnementService::class);

        $suiviF1 = $ctx['suivi1'];
        $suiviF2 = $ctx['suivi2'];

        // Formateur propriétaire : R/W uniquement sur ses propres suivis
        $this->assertTrue($policy->viewAny($ctx['f1User']));
        $this->assertTrue($policy->view($ctx['f1User'], $suiviF1));
        $this->assertFalse($policy->view($ctx['f1User'], $suiviF2));
        $this->assertTrue($policy->create($ctx['f1User']));
        $this->assertTrue($policy->update($ctx['f1User'], $suiviF1));
        $this->assertFalse($policy->update($ctx['f1User'], $suiviF2));
        $this->assertTrue($policy->delete($ctx['f1User'], $suiviF1));
        $this->assertFalse($policy->delete($ctx['f1User'], $suiviF2));

        // Admin : lecture globale stricte (zéro écriture)
        $this->assertTrue($policy->viewAny($ctx['adminUser']));
        $this->assertTrue($policy->view($ctx['adminUser'], $suiviF1));
        $this->assertTrue($policy->view($ctx['adminUser'], $suiviF2));
        $this->assertFalse($policy->create($ctx['adminUser']));
        $this->assertFalse($policy->update($ctx['adminUser'], $suiviF1));
        $this->assertFalse($policy->delete($ctx['adminUser'], $suiviF1));

        // Root : lecture globale (policy refuse écriture)
        $this->assertTrue($policy->viewAny($ctx['rootUser']));
        $this->assertTrue($policy->view($ctx['rootUser'], $suiviF1));
        $this->assertFalse($policy->create($ctx['rootUser']));
        $this->assertFalse($policy->update($ctx['rootUser'], $suiviF1));
        $this->assertFalse($policy->delete($ctx['rootUser'], $suiviF1));

        // Admin-formateur : non concerné (refusé)
        $this->assertFalse($policy->viewAny($ctx['adminFormateurUser']));
        $this->assertFalse($policy->view($ctx['adminFormateurUser'], $suiviF1));
        $this->assertFalse($policy->create($ctx['adminFormateurUser']));

        // Scoping service : formateur 1 ne voit que son suivi ; admin voit les 2
        $this->actingAs($ctx['f1User']);
        $f1Ids = $service->all()->pluck('id')->all();
        $this->assertContains($suiviF1->id, $f1Ids);
        $this->assertNotContains($suiviF2->id, $f1Ids);

        $this->actingAs($ctx['adminUser']);
        $adminIds = $service->all()->pluck('id')->all();
        $this->assertContains($suiviF1->id, $adminIds);
        $this->assertContains($suiviF2->id, $adminIds);

        // Sérialisation admin expose is_admin_viewer=true + métadonnées riches
        $serialized = $service->serializeItem($suiviF1->fresh());
        $this->assertTrue($serialized['is_admin_viewer']);
        $this->assertNotEmpty($serialized['apprenant_nom']);
        $this->assertNotEmpty($serialized['tache_titre']);
        $this->assertNotEmpty($serialized['formateur_nom']);

        // Garde service : admin interdit d'écrire (create / update / destroy)
        $this->expectException(AuthorizationException::class);
        $service->update($suiviF1->id, ['diagnostic' => 'Interdit admin']);
    }

    public function test_admin_create_et_destroy_levent_authorization_exception(): void
    {
        $ctx = $this->createFixture();
        $service = app(SuiviAccompagnementService::class);
        $this->actingAs($ctx['adminUser']);

        try {
            $service->create([
                'realisation_tache_id' => $ctx['rt1']->id,
                'formateur_id' => $ctx['f1']->id,
                'type_remediation' => SuiviAccompagnement::TYPE_INDIVIDUELLE,
                'est_traite' => false,
            ]);
            $this->fail('create() doit lever AuthorizationException pour admin.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $this->expectException(AuthorizationException::class);
        $service->destroy($ctx['suivi1']->id);
    }

    public function test_formateur_force_formateur_id_et_synchro_est_traite_est_resolu_traite_le(): void
    {
        $ctx = $this->createFixture();
        $service = app(SuiviAccompagnementService::class);
        $this->actingAs($ctx['f1User']);

        // Création : tente de passer f2 mais le service force f1
        $created = $service->create([
            'realisation_tache_id' => $ctx['rt1']->id,
            'formateur_id' => $ctx['f2']->id,
            'type_remediation' => SuiviAccompagnement::TYPE_ATELIER_SOUTIEN,
            'diagnostic' => 'Difficulté boucle',
            'est_traite' => false,
        ]);

        $this->assertSame($ctx['f1']->id, (int) $created->formateur_id);
        $this->assertFalse((bool) $created->est_traite);
        $this->assertFalse((bool) $created->est_resolu);
        $this->assertNull($created->traite_le);
        $this->assertStringStartsWith('SUIVI_', $created->reference);

        // Passage à est_traite = true : synchronise est_resolu=true et traite_le=now()
        $treated = $service->updateOnlyExistanteAttribute($created->id, ['est_traite' => true]);
        $this->assertTrue((bool) $treated->est_traite);
        $this->assertTrue((bool) $treated->est_resolu);
        $this->assertNotNull($treated->traite_le);

        // Retour à est_traite = false : remet est_resolu=false et traite_le=null
        $reopened = $service->updateOnlyExistanteAttribute($created->id, ['est_traite' => false]);
        $this->assertFalse((bool) $reopened->est_traite);
        $this->assertFalse((bool) $reopened->est_resolu);
        $this->assertNull($reopened->traite_le);

        // Formateur 1 ne peut pas modifier le suivi du Formateur 2
        $this->expectException(AuthorizationException::class);
        $service->update($ctx['suivi2']->id, ['diagnostic' => 'Non autorisé']);
    }

    private function createFixture(): array
    {
        $filiere = Filiere::query()->first() ?? $this->createFiliereFixture('SA');
        $annee = AnneeFormation::query()->first();
        $etatRp = EtatsRealisationProjet::query()->first();
        if (!$annee || !$etatRp) {
            $this->markTestSkipped('Données AnneeFormation/EtatsRealisationProjet absentes.');
        }

        $sysColor = SysColor::first() ?? SysColor::create(['name' => 'info', 'hex' => '#17a2b8', 'reference' => 'info-sa']);
        $groupe = $this->createGroupeFixture($filiere, $annee, 'SA');
        $f1Ctx = $this->createFormateurWithUser(['index-suiviAccompagnement', 'edit-suiviAccompagnement', 'create-suiviAccompagnement', 'destroy-suiviAccompagnement'], $groupe);
        $f2Ctx = $this->createFormateurWithUser(['index-suiviAccompagnement', 'edit-suiviAccompagnement'], $groupe);

        $adminUser = $this->createUserWithRole(Role::RESPONSABLE_FORMATION_ROLE);
        $rootUser = $this->createUserWithRole('root');
        $adminFormateurUser = $this->createUserWithRole(Role::ADMIN_FORMATEUR_ROLE);

        $wf = WorkflowTache::firstOrCreate(['code' => 'BESOIN_AIDE'], ['titre' => "Besoin d'aide", 'ordre' => 4, 'reference' => 'BESOIN_AIDE', 'sys_color_id' => $sysColor->id]);
        $etat = EtatRealisationTache::withoutGlobalScopes()->where('workflow_tache_id', $wf->id)->first()
            ?? EtatRealisationTache::create(['nom' => "Besoin d'aide", 'workflow_tache_id' => $wf->id, 'formateur_id' => $f1Ctx['formateur']->id, 'sys_color_id' => $sysColor->id, 'ordre' => 1, 'reference' => 'ERT-SA-' . Str::random(5)]);

        $projet1 = $this->createProjetFixture(['filiere_id' => $filiere->id, 'groupe_id' => $groupe->id, 'formateur_id' => $f1Ctx['formateur']->id]);
        $projet2 = $this->createProjetFixture(['filiere_id' => $filiere->id, 'groupe_id' => $groupe->id, 'formateur_id' => $f2Ctx['formateur']->id]);
        $suffix = Str::lower(Str::random(5));

        $rt1 = $this->createRtForProjet($projet1, $groupe, $annee, $etatRp, $etat, '1-' . $suffix);
        $rt2 = $this->createRtForProjet($projet2, $groupe, $annee, $etatRp, $etat, '2-' . $suffix);

        $suivi1 = SuiviAccompagnement::create([
            'realisation_tache_id' => $rt1->id,
            'formateur_id' => $f1Ctx['formateur']->id,
            'type_remediation' => SuiviAccompagnement::TYPE_INDIVIDUELLE,
            'diagnostic' => 'Diagnostic F1',
            'est_traite' => false,
            'est_resolu' => false,
            'reference' => 'SUIVI-F1-' . $suffix,
        ]);
        $suivi2 = SuiviAccompagnement::create([
            'realisation_tache_id' => $rt2->id,
            'formateur_id' => $f2Ctx['formateur']->id,
            'type_remediation' => SuiviAccompagnement::TYPE_TRINOME,
            'diagnostic' => 'Diagnostic F2',
            'est_traite' => false,
            'est_resolu' => false,
            'reference' => 'SUIVI-F2-' . $suffix,
        ]);

        return [
            'f1' => $f1Ctx['formateur'],
            'f1User' => $f1Ctx['user'],
            'f2' => $f2Ctx['formateur'],
            'f2User' => $f2Ctx['user'],
            'adminUser' => $adminUser,
            'rootUser' => $rootUser,
            'adminFormateurUser' => $adminFormateurUser,
            'rt1' => $rt1,
            'rt2' => $rt2,
            'suivi1' => $suivi1,
            'suivi2' => $suivi2,
        ];
    }

    private function createRtForProjet($projet, $groupe, $annee, $etatRp, $etat, string $suffix): RealisationTache
    {
        $appCtx = $this->createApprenantWithUser($groupe, []);
        $tache = Tache::create(['ordre' => 1, 'priorite' => 1, 'titre' => 'Tâche SA ' . $suffix, 'projet_id' => $projet->id, 'reference' => 't-sa-' . $suffix]);
        $aff = $this->createAffectationFixture($projet, $groupe, $annee);
        $ta = TacheAffectation::create(['tache_id' => $tache->id, 'affectation_projet_id' => $aff->id, 'reference' => 'ta-sa-' . $suffix]);
        $rp = RealisationProjet::create(['affectation_projet_id' => $aff->id, 'apprenant_id' => $appCtx['apprenant']->id, 'etats_realisation_projet_id' => $etatRp->id, 'date_debut' => now(), 'date_fin' => now()->addDays(7), 'reference' => 'rp-sa-' . $suffix]);

        return Model::withoutEvents(static fn () => RealisationTache::create([
            'tache_id' => $tache->id,
            'etat_realisation_tache_id' => $etat->id,
            'realisation_projet_id' => $rp->id,
            'tache_affectation_id' => $ta->id,
            'reference' => 'rt-sa-' . $suffix,
        ]));
    }

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web'], ['reference' => $roleName]);
        $email = 'sa-' . Str::slug($roleName) . '-' . Str::lower(Str::random(6)) . '@solicode.test';
        $user = User::create([
            'name' => 'User ' . $roleName,
            'email' => $email,
            'password' => Hash::make('password'),
            'reference' => 'user-sa-' . Str::lower(Str::random(6)),
        ]);
        $user->assignRole($role);

        return $user;
    }
}
