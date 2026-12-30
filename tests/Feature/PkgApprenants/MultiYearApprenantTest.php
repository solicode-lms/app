<?php

namespace Tests\Feature\PkgApprenants;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveAnneeFormationService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\ApprenantKonosy;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgApprenants\Services\ApprenantKonosyService;
use Modules\PkgApprenants\Services\ApprenantService;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Tests\TestCase;

class MultiYearApprenantTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function (): void {
            if (!Schema::hasTable('apprenants') || !Schema::hasTable('annee_formations')) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        if (!Schema::hasTable('apprenants') || !Schema::hasTable('annee_formations')) {
            $this->markTestSkipped('Base de test non migrée pour PkgApprenants.');
        }

        ActiveAnneeFormationService::clearCache();
    }

    private function createUser(string $suffix, string $roleName = Role::RESPONSABLE_FORMATION_ROLE, bool $withPermissions = true): User
    {
        $user = User::create([
            'name' => 'Admin Multi ' . $suffix,
            'email' => 'admin-multi-' . strtolower($suffix) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-MUL-' . $suffix,
            'must_change_password' => false,
        ]);

        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );
        $user->assignRole($role);

        if ($withPermissions) {
            foreach (['index-apprenant', 'create-apprenant', 'edit-apprenant', 'show-apprenant'] as $permName) {
                $perm = Permission::firstOrCreate(
                    ['name' => $permName, 'guard_name' => 'web'],
                    ['reference' => $permName]
                );
                $user->givePermissionTo($perm);
            }
        }

        return $user->fresh(['roles', 'permissions']);
    }

    public function test_konosys_import_two_years_same_groupe_code_preserves_both_groups_and_nom_filiere_works(): void
    {
        $uid = Str::upper(Str::random(5));
        $admin = $this->createUser($uid);
        $this->actingAs($admin);

        // Année courante différente pour vérifier que withoutSystemContextScope fonctionne pendant Konosys
        $anneeActive = AnneeFormation::create([
            'titre' => '2095-2096',
            'date_debut' => '2095-09-01',
            'date_fin' => '2096-07-01',
            'reference' => '2095-2096',
        ]);
        app(ActiveAnneeFormationService::class)->setActiveAnneeFormation($admin, $anneeActive->id);

        $matricule = 'MAT' . $uid;
        $codeGroupe = 'DWB' . $uid;
        $konosysService = app(ApprenantKonosyService::class);

        $k1 = new ApprenantKonosy([
            'MatriculeEtudiant' => $matricule,
            'Nom' => 'El Amrani',
            'Prenom' => 'Salma',
            'Sexe' => 'F',
            'EtudiantActif' => 'Oui',
            'Diplome' => 'TS',
            'CodeDiplome' => $codeGroupe,
            'DateNaissance' => '15/03/2004',
            'DateInscription' => '10/10/2024',
            'LieuNaissance' => 'Tanger',
            'CIN' => 'KB' . $uid,
            'NTelephone' => '0600000001',
            'Adresse' => 'Tanger',
            'Nationalite' => 'MA',
            'Nom_Arabe' => 'العمراني',
            'Prenom_Arabe' => 'سلمى',
            'NiveauScolaire' => 'BAC',
        ]);
        $konosysService->updateOrCreateDataFromApprenantKonosys($k1);

        $k2 = new ApprenantKonosy([
            'MatriculeEtudiant' => $matricule,
            'Nom' => 'El Amrani',
            'Prenom' => 'Salma',
            'Sexe' => 'F',
            'EtudiantActif' => 'Oui',
            'Diplome' => 'TS',
            'CodeDiplome' => $codeGroupe,
            'DateNaissance' => '15/03/2004',
            'DateInscription' => '10/10/2025',
            'LieuNaissance' => 'Tanger',
            'CIN' => 'KB' . $uid,
            'NTelephone' => '0600000002',
            'Adresse' => 'Tanger',
            'Nationalite' => 'MA',
            'Nom_Arabe' => 'العمراني',
            'Prenom_Arabe' => 'سلمى',
            'NiveauScolaire' => 'BAC',
        ]);
        $konosysService->updateOrCreateDataFromApprenantKonosys($k2);

        $groupes = ActiveAnneeFormationService::withoutSystemContextScope(
            fn () => Groupe::where('code', $codeGroupe)->get()
        );
        $this->assertCount(2, $groupes);

        $apprenant = Apprenant::where('matricule', $matricule)->first();
        $this->assertNotNull($apprenant);
        $this->assertCount(2, $apprenant->groupes);

        // La lecture avec attribut dynamique nom_filiere ne doit plus lever "Subquery returns more than 1 row"
        $fetched = Apprenant::query()->find($apprenant->id);
        $this->assertNotNull($fetched);
    }

    public function test_manual_create_with_existing_matricule_reattaches_without_detaching_previous_groups(): void
    {
        $uid = Str::upper(Str::random(5));
        $admin = $this->createUser($uid);
        $this->actingAs($admin);

        $annee1 = AnneeFormation::create([
            'titre' => '2091-' . $uid,
            'date_debut' => '2091-09-01',
            'date_fin' => '2092-07-01',
            'reference' => '2091-' . $uid,
        ]);
        $annee2 = AnneeFormation::create([
            'titre' => '2092-' . $uid,
            'date_debut' => '2092-09-01',
            'date_fin' => '2093-07-01',
            'reference' => '2092-' . $uid,
        ]);

        $filiere = Filiere::create([
            'code' => 'FLM-' . $uid,
            'nom' => 'Dev ' . $uid,
            'reference' => 'FLM-' . $uid,
        ]);
        $groupe1 = Groupe::create([
            'code' => 'G1-' . $uid,
            'nom' => 'G1',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee1->id,
            'reference' => 'G1-' . $uid . '-' . $annee1->reference,
        ]);
        $groupe2 = Groupe::create([
            'code' => 'G2-' . $uid,
            'nom' => 'G2',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee2->id,
            'reference' => 'G2-' . $uid . '-' . $annee2->reference,
        ]);

        $service = app(ApprenantService::class);
        $first = $service->create([
            'nom' => 'Bennani',
            'prenom' => 'Yassine',
            'nom_arab' => 'بناني',
            'prenom_arab' => 'ياسين',
            'tele_num' => '0600000003',
            'sexe' => 'M',
            'matricule' => 'DUP-' . $uid,
            'actif' => false,
            'groupes' => [$groupe1->id],
        ]);
        $originalId = $first->id;
        $originalRef = $first->reference;
        $originalUserId = $first->user_id;

        // Deuxième création manuelle avec le même matricule + nouveau groupe
        $second = $service->create([
            'nom' => 'Bennani',
            'prenom' => 'Yassine Modifié',
            'nom_arab' => 'بناني',
            'prenom_arab' => 'ياسين',
            'tele_num' => '0600000003',
            'sexe' => 'M',
            'matricule' => 'DUP-' . $uid,
            'actif' => true,
            'groupes' => [$groupe2->id],
        ]);

        $this->assertSame($originalId, $second->id);
        $this->assertSame($originalRef, $second->reference);
        $this->assertSame($originalUserId, $second->user_id);
        $this->assertTrue((bool) $second->actif);

        $attachedIds = $second->groupes->pluck('id')->all();
        $this->assertContains($groupe1->id, $attachedIds);
        $this->assertContains($groupe2->id, $attachedIds);
    }

    public function test_reinscription_endpoints_filter_candidates_validate_year_and_attach_without_detaching(): void
    {
        $uid = Str::upper(Str::random(5));
        $noPermUser = $this->createUser('NP' . $uid, Role::APPRENANT_ROLE, false);
        $admin = $this->createUser($uid, Role::RESPONSABLE_FORMATION_ROLE, true);

        $anneeOld = AnneeFormation::create([
            'titre' => '2093-' . $uid,
            'date_debut' => '2093-09-01',
            'date_fin' => '2094-07-01',
            'reference' => '2093-' . $uid,
        ]);
        $anneeActive = AnneeFormation::create([
            'titre' => '2094-' . $uid,
            'date_debut' => '2094-09-01',
            'date_fin' => '2095-07-01',
            'reference' => '2094-' . $uid,
        ]);

        $filiere = Filiere::create([
            'code' => 'FLR-' . $uid,
            'nom' => 'Filière R ' . $uid,
            'reference' => 'FLR-' . $uid,
        ]);
        $groupeOld = Groupe::create([
            'code' => 'GO-' . $uid,
            'nom' => 'Ancien',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $anneeOld->id,
            'reference' => 'GO-' . $uid . '-' . $anneeOld->reference,
        ]);
        $groupeActive = Groupe::create([
            'code' => 'GN-' . $uid,
            'nom' => 'Actif',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $anneeActive->id,
            'reference' => 'GN-' . $uid . '-' . $anneeActive->reference,
        ]);

        $candidat = Apprenant::create([
            'nom' => 'Candidat',
            'prenom' => 'Rattrap',
            'nom_arab' => 'مرشح',
            'prenom_arab' => 'تدارك',
            'tele_num' => '0600000004',
            'sexe' => 'M',
            'matricule' => 'REIN-' . $uid,
            'reference' => 'REIN-' . $uid,
            'actif' => false,
        ]);
        $candidat->groupes()->sync([$groupeOld->id]);

        // 403 sans permission
        $this->actingAs($noPermUser)
            ->getJson(route('apprenants.reinscription.candidats'))
            ->assertForbidden();

        // Admin sur l'année active
        $this->actingAs($admin);
        app(ActiveAnneeFormationService::class)->setActiveAnneeFormation($admin, $anneeActive->id);

        $candResp = $this->getJson(route('apprenants.reinscription.candidats', ['q' => 'REIN-' . $uid]));
        $candResp->assertOk()
            ->assertJsonPath('success', true);
        $idsReturned = collect($candResp->json('candidats'))->pluck('id')->all();
        $this->assertContains($candidat->id, $idsReturned);

        // Refus si le groupe cible n'appartient pas à l'année active
        $this->postJson(route('apprenants.reinscription.store'), [
            'groupe_id' => $groupeOld->id,
            'apprenant_ids' => [$candidat->id],
        ])->assertStatus(422);

        // Réinscription valide dans le groupe de l'année active
        $storeResp = $this->postJson(route('apprenants.reinscription.store'), [
            'groupe_id' => $groupeActive->id,
            'apprenant_ids' => [$candidat->id],
            'reactiver' => true,
        ]);
        $storeResp->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 1);

        $candidat = Apprenant::withoutGlobalScope('inactif')->with('groupes')->find($candidat->id);
        $this->assertTrue((bool) $candidat->actif);
        $this->assertContains($groupeOld->id, $candidat->groupes->pluck('id')->all());
        $this->assertContains($groupeActive->id, $candidat->groupes->pluck('id')->all());

        // N'apparaît plus dans les candidats hors année active
        $candAfter = $this->getJson(route('apprenants.reinscription.candidats', ['q' => 'REIN-' . $uid]));
        $this->assertNotContains($candidat->id, collect($candAfter->json('candidats'))->pluck('id')->all());

        // La page index affiche le bouton d'inscription d'apprenants existants
        $this->get(route('apprenants.index'))
            ->assertOk()
            ->assertSee('Inscrire des apprenants existants');
    }
}
