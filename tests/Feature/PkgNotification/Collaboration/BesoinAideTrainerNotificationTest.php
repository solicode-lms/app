<?php

namespace Tests\Feature\PkgNotification\Collaboration;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\SysColor;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Models\Notification;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\EtatsRealisationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Tests\TestCase;

class BesoinAideTrainerNotificationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('notifications') || !Schema::hasTable('realisation_taches')) {
            $this->markTestSkipped('Tables PkgNotification / PkgRealisationTache absentes.');
        }

        NotificationService::clearRequestDeduplication();
    }

    private function seedScenario(): array
    {
        $uid = Str::upper(Str::random(5));
        $annee = app(AnneeFormationService::class)->getCurrentAnneeFormation();
        $filiere = Filiere::firstOrCreate(['code' => 'FIL-BA-' . $uid], ['nom' => 'Filière ' . $uid, 'reference' => 'FIL-BA-' . $uid]);
        $roleFormateur = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $roleApprenant = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

        $userForm = User::create([
            'name' => 'Formateur BA ' . $uid,
            'email' => 'form.ba.' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FBA-' . $uid,
            'must_change_password' => false,
        ]);
        $userForm->assignRole($roleFormateur);

        $formateur = Formateur::create([
            'matricule' => 'MAT-FBA-' . $uid,
            'nom' => 'Form',
            'prenom' => $uid,
            'email' => $userForm->email,
            'user_id' => $userForm->id,
            'reference' => 'FRM-BA-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GBA-' . $uid,
            'nom' => 'Groupe BA ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GBA-' . $uid,
        ]);
        $projet = Projet::create([
            'titre' => 'Projet BA ' . $uid,
            'ordre' => 1,
            'travail_a_faire' => 'Travail test',
            'critere_de_travail' => 'Critères test',
            'filiere_id' => $filiere->id,
            'groupe_id' => $groupe->id,
            'formateur_id' => $formateur->id,
            'reference' => 'PRJ-BA-' . $uid,
        ]);
        $aff = Model::withoutEvents(static fn () => AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->subDay(),
            'date_fin' => now()->addDays(4),
            'reference' => 'AFF-BA-' . $uid,
        ]));

        $tache = Model::withoutEvents(static fn () => Tache::create([
            'ordre' => 1,
            'priorite' => 1,
            'titre' => 'Installer Laravel ' . $uid,
            'projet_id' => $projet->id,
            'is_live_coding_task' => false,
            'reference' => 'TCH-BA-' . $uid,
        ]));
        $ta = Model::withoutEvents(static fn () => TacheAffectation::create([
            'tache_id' => $tache->id,
            'affectation_projet_id' => $aff->id,
            'reference' => 'TA-BA-' . $uid,
        ]));

        $wfIp = WorkflowTache::where('code', 'IN_PROGRESS')->first();
        $wfBa = WorkflowTache::where('code', 'BESOIN_AIDE')->first();
        $etatRp = EtatsRealisationProjet::first();
        if (!$wfIp || !$wfBa || !$etatRp) {
            $this->markTestSkipped('Workflows IN_PROGRESS / BESOIN_AIDE requis.');
        }

        $sysColor = SysColor::first() ?? SysColor::create(['name' => 'info', 'hex' => '#17a2b8', 'reference' => 'info-ba-' . $uid]);
        $etatIp = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfIp->id, 'formateur_id' => $formateur->id],
            ['nom' => 'En cours', 'ordre' => 2, 'sys_color_id' => $sysColor->id, 'reference' => 'ERT-IP-BA-' . $uid]
        );
        $etatBa = EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wfBa->id, 'formateur_id' => $formateur->id],
            ['nom' => "Besoin d'aide", 'ordre' => 4, 'sys_color_id' => $sysColor->id, 'is_editable_only_by_formateur' => false, 'reference' => 'ERT-BA-' . $uid]
        );

        $learners = [];
        foreach (['Amine', 'Salma', 'Youssef'] as $idx => $firstName) {
            $n = $idx + 1;
            $u = User::create([
                'name' => $firstName . ' Test',
                'email' => strtolower($firstName) . '.ba.' . strtolower($uid) . '@example.test',
                'password' => Hash::make('password'),
                'reference' => "U{$n}-BA-{$uid}",
                'must_change_password' => false,
            ]);
            $u->assignRole($roleApprenant);
            $a = Apprenant::create([
                'nom' => 'El' . $n,
                'prenom' => $firstName,
                'nom_arab' => 'اختبار',
                'prenom_arab' => 'متدرب',
                'tele_num' => '060000000' . $n,
                'matricule' => "MAT-A{$n}-BA-{$uid}",
                'sexe' => 'M',
                'actif' => true,
                'user_id' => $u->id,
                'groupe_id' => $groupe->id,
                'reference' => "A{$n}-BA-{$uid}",
            ]);
            $a->groupes()->syncWithoutDetaching([$groupe->id]);
            $rp = Model::withoutEvents(static fn () => RealisationProjet::create([
                'affectation_projet_id' => $aff->id,
                'apprenant_id' => $a->id,
                'etats_realisation_projet_id' => $etatRp->id,
                'date_debut' => now()->subDay(),
                'date_fin' => now()->addDays(4),
                'reference' => "RP{$n}-BA-{$uid}",
            ]));
            $rt = Model::withoutEvents(static fn () => RealisationTache::create([
                'tache_id' => $tache->id,
                'tache_affectation_id' => $ta->id,
                'realisation_projet_id' => $rp->id,
                'etat_realisation_tache_id' => $etatIp->id,
                'reference' => "RT{$n}-BA-{$uid}",
            ]));
            $learners[$n] = compact('u', 'a', 'rt');
        }

        return compact('userForm', 'formateur', 'tache', 'etatIp', 'etatBa', 'learners');
    }

    public function test_besoin_aide_notifies_trainer_once_per_unread_task_and_merges_multiple_learners(): void
    {
        $ctx = $this->seedScenario();
        $rtService = app(RealisationTacheService::class);
        $notifService = app(NotificationService::class);

        // 1. Apprenant 1 passe la tâche en Besoin d'aide -> 1 notification créée pour le formateur
        $this->actingAs($ctx['learners'][1]['u']);
        $rtService->demanderAideRemediation($ctx['learners'][1]['rt']->id, $ctx['learners'][1]['u']);

        $notifs1 = Notification::where('user_id', $ctx['userForm']->id)
            ->where('type', NotificationType::BESOIN_AIDE->value)
            ->get();

        $this->assertCount(1, $notifs1);
        $firstNotif = $notifs1->first();
        $this->assertFalse((bool) $firstNotif->is_read);
        $this->assertStringContainsString('El1 Amine', (string) $firstNotif->message);
        $this->assertSame(1, (int) ($firstNotif->data['besoin_aide_count'] ?? 0));

        // 2. Apprenant 2 passe la MÊME tâche en Besoin d'aide -> même notification modifiée en place (pas de 2e ligne)
        $this->actingAs($ctx['learners'][2]['u']);
        $rtService->update($ctx['learners'][2]['rt']->id, [
            'etat_realisation_tache_id' => $ctx['etatBa']->id,
        ]);

        $notifs2 = Notification::where('user_id', $ctx['userForm']->id)
            ->where('type', NotificationType::BESOIN_AIDE->value)
            ->get();

        $this->assertCount(1, $notifs2, 'Aucune seconde notification ne doit être créée tant que la première est non lue.');
        $mergedNotif = $notifs2->first();
        $this->assertSame($firstNotif->id, $mergedNotif->id);
        $this->assertSame(2, (int) ($mergedNotif->data['besoin_aide_count'] ?? 0));
        $this->assertStringContainsString('2 apprenants', (string) $mergedNotif->title);
        $this->assertStringContainsString('El1 Amine', (string) $mergedNotif->message);
        $this->assertStringContainsString('El2 Salma', (string) $mergedNotif->message);
        $this->assertStringContainsString('tache_id', (string) ($mergedNotif->data['lien'] ?? ''));

        // 3. Apprenant 1 repasse en cours puis de nouveau Besoin d'aide (toujours non lue) -> compteur reste à 2
        $this->actingAs($ctx['learners'][1]['u']);
        $rtService->update($ctx['learners'][1]['rt']->id, ['etat_realisation_tache_id' => $ctx['etatIp']->id]);
        $rtService->update($ctx['learners'][1]['rt']->id, ['etat_realisation_tache_id' => $ctx['etatBa']->id]);

        $mergedNotif->refresh();
        $this->assertSame(2, (int) ($mergedNotif->data['besoin_aide_count'] ?? 0));

        // 4. Formateur marque la notification comme lue, puis Apprenant 3 demande de l'aide -> nouvelle notification
        $notifService->markAsRead($mergedNotif->id);
        $this->assertTrue((bool) $mergedNotif->fresh()->is_read);

        $this->actingAs($ctx['learners'][3]['u']);
        $rtService->demanderAideRemediation($ctx['learners'][3]['rt']->id, $ctx['learners'][3]['u']);

        $notifsAfterRead = Notification::where('user_id', $ctx['userForm']->id)
            ->where('type', NotificationType::BESOIN_AIDE->value)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $notifsAfterRead);
        $this->assertFalse((bool) $notifsAfterRead->last()->is_read);
        $this->assertStringContainsString('El3 Youssef', (string) $notifsAfterRead->last()->message);
        $this->assertSame(1, (int) ($notifsAfterRead->last()->data['besoin_aide_count'] ?? 0));
    }

    public function test_trainer_changing_task_to_besoin_aide_does_not_self_notify(): void
    {
        $ctx = $this->seedScenario();
        $rtService = app(RealisationTacheService::class);

        $this->actingAs($ctx['userForm']);
        $rtService->update($ctx['learners'][1]['rt']->id, [
            'etat_realisation_tache_id' => $ctx['etatBa']->id,
        ]);

        $this->assertSame(
            0,
            Notification::where('user_id', $ctx['userForm']->id)
                ->where('type', NotificationType::BESOIN_AIDE->value)
                ->count()
        );
    }
}
