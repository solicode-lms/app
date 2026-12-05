<?php

namespace Tests\Feature\PkgFormation\Formateur;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Models\Specialite;
use Tests\TestCase;

class FormateurStatFilterTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        $this->afterApplicationCreated(function () {
            try {
                if (!Schema::hasTable('formateurs') || !Schema::hasTable('specialites')) {
                    config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                    DB::purge('mysql');
                }
            } catch (\Throwable $e) {
                config(['database.connections.mysql.database' => env('TEST_MIGRATED_DB', 'solicode_2026')]);
                DB::purge('mysql');
            }
        });

        parent::setUp();

        try {
            if (!Schema::hasTable('formateurs') || !Schema::hasTable('specialites')) {
                $this->markTestSkipped('Les tables PkgFormation ne sont pas migrées sur la base de test.');
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    private function createRootUser(): User
    {
        $uid = Str::lower(Str::random(8));
        $rootRole = Role::firstOrCreate(
            ['name' => 'root', 'guard_name' => 'web'],
            ['reference' => 'root']
        );

        $user = User::create([
            'name' => 'Root Formateur ' . $uid,
            'email' => "root_formateur_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'root_formateur_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($rootRole);

        return $user;
    }

    public function test_clicking_specialite_stat_badge_filters_formateurs_by_specialite_id(): void
    {
        $user = $this->createRootUser();
        $suffix = Str::lower(Str::random(6));

        $specialiteA = Specialite::create([
            'nom' => 'Communication efficace ' . $suffix,
            'reference' => 'spec-comm-' . $suffix,
        ]);

        $specialiteB = Specialite::create([
            'nom' => 'Developpement Web ' . $suffix,
            'reference' => 'spec-web-' . $suffix,
        ]);

        $formateurA = Formateur::create([
            'matricule' => 'MAT-A-' . $suffix,
            'nom' => 'Alami',
            'prenom' => 'Sara',
            'reference' => 'form-a-' . $suffix,
        ]);
        $formateurA->specialites()->sync([$specialiteA->id]);

        $formateurB = Formateur::create([
            'matricule' => 'MAT-B-' . $suffix,
            'nom' => 'Bennani',
            'prenom' => 'Karim',
            'reference' => 'form-b-' . $suffix,
        ]);
        $formateurB->specialites()->sync([$specialiteB->id]);

        // Les stats JSON exposent bien filterField = specialite_id
        $indexRes = $this->actingAs($user)
            ->getJson('/admin/PkgFormation/formateurs')
            ->assertOk()
            ->assertJsonFragment([
                'code' => 'specialite_' . $specialiteA->id,
                'label' => $specialiteA->nom,
                'value' => 1,
                'filterField' => 'specialite_id',
                'filterValue' => (string) $specialiteA->id,
            ]);

        // Le filtre ?specialite_id= retourne uniquement les formateurs de cette spécialité
        $filteredRes = $this->actingAs($user)
            ->getJson("/admin/PkgFormation/formateurs?specialite_id={$specialiteA->id}")
            ->assertOk();

        $returnedIds = collect($filteredRes->json('data'))->pluck('id')->all();
        $this->assertContains($formateurA->id, $returnedIds);
        $this->assertNotContains($formateurB->id, $returnedIds);
    }
}
