<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Permission;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgSessions\Models\SessionFormation;

/**
 * Helpers mutualisés pour les tests Feature Gestion de Projet (base dédiée `solicode_2026_testing`).
 */
trait InteractsWithProjetFixtures
{
    protected function ensureProjetTestingTables(array $requiredTables = ['projets']): void
    {
        try {
            foreach ($requiredTables as $table) {
                if (!Schema::hasTable($table)) {
                    $this->markTestSkipped("La table [{$table}] n'est pas migrée sur la base de test.");
                }
            }
        } catch (\Throwable $e) {
            $this->markTestSkipped('Base de test indisponible : ' . $e->getMessage());
        }
    }

    protected function createUserWithRole(string $roleName, array $permissions = []): User
    {
        $uid = Str::lower(Str::random(8));
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );

        foreach ($permissions as $permName) {
            $perm = Permission::firstOrCreate(
                ['name' => $permName, 'guard_name' => 'web'],
                ['reference' => $permName]
            );
            if (!$role->hasPermissionTo($perm)) {
                $role->givePermissionTo($perm);
            }
        }

        $user = User::create([
            'name' => 'User Test ' . $uid,
            'email' => "user_test_{$uid}@solicode.test",
            'password' => Hash::make('password'),
            'reference' => 'user_test_' . $uid,
            'must_change_password' => false,
        ]);
        $user->assignRole($role);

        return $user;
    }

    /**
     * @return array{user: User, formateur: Formateur}
     */
    protected function createFormateurWithUser(
        array $permissions = [],
        ?Groupe $groupe = null,
        string $roleName = 'formateur'
    ): array {
        $uid = Str::lower(Str::random(6));
        $user = $this->createUserWithRole($roleName, $permissions);
        $formateur = Formateur::create([
            'matricule' => 'MAT-' . strtoupper($uid),
            'nom' => 'Formateur',
            'prenom' => 'Test ' . $uid,
            'email' => $user->email,
            'user_id' => $user->id,
            'reference' => 'form-' . $uid,
        ]);

        if ($groupe) {
            $formateur->groupes()->attach($groupe->id);
        }

        return ['user' => $user, 'formateur' => $formateur];
    }

    /**
     * @return array{user: User, apprenant: Apprenant}
     */
    protected function createApprenantWithUser(
        Groupe $groupe,
        array $permissions = [],
        bool $actif = true
    ): array {
        $uid = Str::lower(Str::random(6));
        $user = $this->createUserWithRole('apprenant', $permissions);
        $apprenant = Apprenant::create([
            'matricule' => 'APR-' . strtoupper($uid),
            'nom' => 'Apprenant',
            'prenom' => 'Test ' . $uid,
            'nom_arab' => 'متعلم',
            'prenom_arab' => 'تجربة',
            'tele_num' => '0600000000',
            'sexe' => 'M',
            'email' => $user->email,
            'user_id' => $user->id,
            'actif' => $actif,
            'reference' => 'apr-' . $uid,
        ]);
        $apprenant->groupes()->attach($groupe->id);

        return ['user' => $user, 'apprenant' => $apprenant];
    }

    protected function createFiliereFixture(string $prefix = 'FIL'): Filiere
    {
        $suffix = Str::lower(Str::random(5));

        return Filiere::create([
            'code' => $prefix . '-' . strtoupper($suffix),
            'nom' => 'Filière ' . $prefix . ' ' . $suffix,
            'reference' => Str::lower($prefix) . '-' . $suffix,
        ]);
    }

    protected function createGroupeFixture(Filiere $filiere, AnneeFormation $annee, string $prefix = 'GRP'): Groupe
    {
        $suffix = Str::lower(Str::random(5));

        return Groupe::create([
            'code' => $prefix . '-' . strtoupper($suffix),
            'nom' => 'Groupe ' . $prefix . ' ' . $suffix,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => Str::lower($prefix) . '-' . $suffix,
        ]);
    }

    protected function createProjetFixture(array $overrides = []): Projet
    {
        $suffix = Str::lower(Str::random(6));
        $filiere = $overrides['filiere_id'] ?? Filiere::query()->value('id');
        $groupe = $overrides['groupe_id'] ?? Groupe::query()->value('id');
        $formateur = $overrides['formateur_id'] ?? Formateur::query()->value('id');

        if (!$filiere || !$groupe || !$formateur) {
            $this->markTestSkipped('Données Filiere/Groupe/Formateur absentes pour ce test.');
        }

        return Projet::create(array_merge([
            'ordre' => 1,
            'titre' => 'Projet Fixture ' . $suffix,
            'travail_a_faire' => '<p>Travail fixture</p>',
            'critere_de_travail' => '<p>Critère fixture</p>',
            'filiere_id' => $filiere,
            'groupe_id' => $groupe,
            'formateur_id' => $formateur,
            'reference' => 'proj-fix-' . $suffix,
        ], $overrides));
    }

    protected function createAffectationFixture(
        Projet $projet,
        Groupe $groupe,
        AnneeFormation $annee,
        array $overrides = [],
        bool $withoutEvents = true
    ): AffectationProjet {
        $suffix = Str::lower(Str::random(5));
        $payload = array_merge([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->format('Y-m-d H:i:s'),
            'date_fin' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'seuil_blocage_minutes' => 30,
            'seuil_live_coding' => 50,
            'reference' => 'aff-fix-' . $suffix,
        ], $overrides);

        if ($withoutEvents) {
            return AffectationProjet::withoutEvents(static fn () => AffectationProjet::create($payload));
        }

        return AffectationProjet::create($payload);
    }

    protected function createSessionFormationFixture(
        Filiere $filiere,
        AnneeFormation $annee,
        array $overrides = []
    ): SessionFormation {
        $suffix = Str::lower(Str::random(5));

        return SessionFormation::create(array_merge([
            'titre' => 'Session Test ' . $suffix,
            'code' => 'SES-' . strtoupper($suffix),
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'objectifs_pedagogique' => '<p>Objectifs session</p>',
            'titre_prototype' => 'Prototype ' . $suffix,
            'description_prototype' => '<p>Description prototype</p>',
            'titre_projet' => 'Projet ' . $suffix,
            'description_projet' => '<p>Description session</p>',
            'contraintes_projet' => '<p>Contraintes session</p>',
            'reference' => 'ses-fix-' . $suffix,
        ], $overrides));
    }

    protected function resolveEtatByWorkflowCode(string $code, ?int $formateurId = null): ?EtatRealisationTache
    {
        return EtatRealisationTache::withoutGlobalScopes()
            ->whereHas('workflowTache', static fn ($q) => $q->where('code', $code))
            ->when($formateurId, static fn ($q) => $q->where('formateur_id', $formateurId))
            ->first()
            ?? EtatRealisationTache::withoutGlobalScopes()
                ->whereHas('workflowTache', static fn ($q) => $q->where('code', $code))
                ->first();
    }
}
