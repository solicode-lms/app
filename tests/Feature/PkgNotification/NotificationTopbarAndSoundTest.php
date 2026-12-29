<?php

namespace Tests\Feature\PkgNotification;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Models\UserPackageParametre;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Services\NotificationService;
use Tests\TestCase;

class NotificationTopbarAndSoundTest extends TestCase
{
    use DatabaseTransactions;

    protected NotificationService $notificationService;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('notifications') || !Schema::hasTable('groupe_dashboard_configs')) {
            $this->markTestSkipped('Tables notifications ou groupe_dashboard_configs non migrées.');
        }

        if (
            !Schema::hasColumn('notifications', 'priority')
            || !Schema::hasColumn('notifications', 'is_sound_alert')
            || !Schema::hasColumn('groupe_dashboard_configs', 'is_notifications_sound_muted')
        ) {
            $this->markTestSkipped('Migration sonore 2026_12_29_000002 en attente d\'exécution.');
        }

        $this->notificationService = app(NotificationService::class);
        app(ActiveRoleService::class)->clearCache();
    }

    private function createUser(string $prefix, string $roleName, ?string $name = null): User
    {
        $uid = Str::upper(Str::random(6));
        $user = User::create([
            'name' => $name ?: "{$prefix} {$uid}",
            'email' => strtolower($prefix) . '-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => "USR-{$prefix}-{$uid}",
            'must_change_password' => false,
        ]);

        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['reference' => $roleName]
        );
        $user->assignRole($role);

        return $user->fresh('roles');
    }

    private function createFormateurWithGroupeAndApprenant(): array
    {
        $uid = Str::upper(Str::random(5));
        $formateurUser = $this->createUser('FRM', Role::FORMATEUR_ROLE, 'Formateur Test ' . $uid);
        $apprenantUser = $this->createUser('APP', Role::APPRENANT_ROLE, 'Apprenant Test ' . $uid);

        $annee = AnneeFormation::first() ?? AnneeFormation::create([
            'titre' => '2026-2027-' . $uid,
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-01',
            'reference' => 'ANN-' . $uid,
        ]);
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FL-' . $uid,
            'nom' => 'Filière ' . $uid,
            'reference' => 'FL-' . $uid,
        ]);

        $formateur = Formateur::create([
            'matricule' => 'MAT-F-' . $uid,
            'nom' => 'Test',
            'prenom' => 'Formateur ' . $uid,
            'email' => $formateurUser->email,
            'user_id' => $formateurUser->id,
            'reference' => 'FRM-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GRP-' . $uid,
            'nom' => 'Groupe ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-' . $uid,
        ]);
        $groupe->formateurs()->sync([$formateur->id]);

        $apprenant = Apprenant::create([
            'nom' => 'App',
            'prenom' => $uid,
            'nom_arab' => 'طالب',
            'prenom_arab' => $uid,
            'tele_num' => '0600000000',
            'sexe' => 'M',
            'matricule' => 'MAT-A-' . $uid,
            'reference' => 'APP-' . $uid,
            'actif' => true,
            'user_id' => $apprenantUser->id,
        ]);
        $apprenant->groupes()->sync([$groupe->id]);

        return [$formateurUser->fresh(['roles', 'formateur']), $apprenantUser->fresh(['roles', 'apprenant']), $groupe];
    }

    public function test_topbar_feed_renders_bell_priority_flags_and_supports_mark_as_read(): void
    {
        $apprenant = $this->createUser('NOTIF', Role::APPRENANT_ROLE);
        $otherUser = $this->createUser('OTHER', Role::APPRENANT_ROLE);

        $normalNotif = $this->notificationService->sendNotification(
            $apprenant->id,
            'Nouvelle tâche',
            'Une tâche normale vous attend.',
            ['lien' => '/admin'],
            NotificationType::NOUVELLE_TACHE->value
        );
        $priorityNotif = $this->notificationService->sendNotification(
            $apprenant->id,
            'Feedback formateur',
            'Votre travail nécessite une révision.',
            ['lien' => '/admin'],
            NotificationType::FEEDBACK_FORMATEUR->value
        );

        $this->assertSame(NotificationService::PRIORITY_NORMAL, $normalNotif->priority);
        $this->assertFalse((bool) $normalNotif->is_sound_alert);
        $this->assertTrue((bool) $priorityNotif->is_sound_alert);

        Auth::login($apprenant);
        $topbarHtml = view('layouts.tw._topbar')->render();
        $this->assertStringContainsString('data-aui-topbar-notifications', $topbarHtml);
        $this->assertStringContainsString('data-aui-notifications-trigger', $topbarHtml);
        $this->assertStringContainsString('data-aui-sound-toggle', $topbarHtml);
        $this->assertStringContainsString('data-aui-sound-volume', $topbarHtml);
        $this->assertStringContainsString('data-aui-desktop-prompt', $topbarHtml);

        $feed = $this->actingAs($apprenant)
            ->getJson(route('notifications.getUserNotifications', ['json' => 1]))
            ->assertOk()
            ->assertJsonPath('changed', true)
            ->assertJsonPath('unread_count', 2)
            ->assertJsonPath('latest_unread_id', $priorityNotif->id)
            ->assertJsonPath('sound_state.effective_mode', NotificationService::SOUND_MODE_ALL)
            ->assertJsonPath('sound_state.sound_volume', NotificationService::DEFAULT_SOUND_VOLUME);

        $this->assertNotEmpty($feed->json('v'));

        $this->assertCount(2, $feed->json('items'));
        $this->assertTrue((bool) $feed->json('items.0.is_priority'));

        // Autre utilisateur bloqué sur markAsRead
        $this->actingAs($otherUser)
            ->postJson(route('notifications.markAsRead', ['id' => $normalNotif->id]))
            ->assertForbidden();

        // Propriétaire marque une notification puis toutes comme lues
        $this->actingAs($apprenant)
            ->postJson(route('notifications.markAsRead', ['id' => $normalNotif->id]))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->actingAs($apprenant)
            ->getJson(route('notifications.markAllAsRead'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_user_can_switch_between_all_priority_only_and_muted_sound_modes(): void
    {
        $apprenant = $this->createUser('SND', Role::APPRENANT_ROLE);

        $this->actingAs($apprenant)
            ->postJson(route('notifications.soundPreference'), [
                'sound_mode' => NotificationService::SOUND_MODE_PRIORITY_ONLY,
            ])
            ->assertOk()
            ->assertJsonPath('sound_state.user_mode', NotificationService::SOUND_MODE_PRIORITY_ONLY)
            ->assertJsonPath('sound_state.effective_mode', NotificationService::SOUND_MODE_PRIORITY_ONLY);

        $this->actingAs($apprenant)
            ->postJson(route('notifications.soundPreference'), [
                'sound_mode' => NotificationService::SOUND_MODE_MUTED,
            ])
            ->assertOk()
            ->assertJsonPath('sound_state.user_muted', true)
            ->assertJsonPath('sound_state.effective_muted', true);

        $param = UserPackageParametre::where('user_id', $apprenant->id)
            ->where('package', NotificationService::PARAM_PACKAGE)
            ->first();
        $this->assertNotNull($param);
        $this->assertSame(NotificationService::SOUND_MODE_MUTED, $param->parametres[NotificationService::PARAM_SOUND_MODE] ?? null);
    }

    public function test_trainer_group_mute_overrides_apprenant_sound_displays_trainer_notice_and_preserves_preference(): void
    {
        [$formateurUser, $apprenantUser, $groupe] = $this->createFormateurWithGroupeAndApprenant();

        // L'apprenant choisit le mode "prioritaires uniquement"
        $this->actingAs($apprenantUser)
            ->postJson(route('notifications.soundPreference'), [
                'sound_mode' => NotificationService::SOUND_MODE_PRIORITY_ONLY,
            ])
            ->assertOk();

        // Un apprenant ne peut pas muter le groupe
        $this->actingAs($apprenantUser)
            ->postJson(route('widgetUtilisateurs.groupeDashboard.notificationSound'), [
                'groupe_id' => $groupe->id,
                'is_notifications_sound_muted' => true,
            ])
            ->assertForbidden();

        // Le formateur mute le son pour tout le groupe
        $this->actingAs($formateurUser)
            ->postJson(route('widgetUtilisateurs.groupeDashboard.notificationSound'), [
                'groupe_id' => $groupe->id,
                'is_notifications_sound_muted' => true,
            ])
            ->assertOk()
            ->assertJsonPath('summary.is_notifications_sound_muted', true)
            ->assertJsonPath('summary.sound_muted_by_name', $formateurUser->name);

        // L'apprenant voit que le formateur a coupé le son et ne peut pas contourner
        $feed = $this->actingAs($apprenantUser)
            ->getJson(route('notifications.getUserNotifications', ['json' => 1]))
            ->assertOk()
            ->assertJsonPath('sound_state.muted_by_trainer', true)
            ->assertJsonPath('sound_state.effective_muted', true)
            ->assertJsonPath('sound_state.effective_mode', NotificationService::SOUND_MODE_MUTED)
            ->assertJsonPath('sound_state.trainer_name', $formateurUser->name)
            ->assertJsonPath('sound_state.groupe_label', $groupe->code);

        $this->assertSame(NotificationService::SOUND_MODE_PRIORITY_ONLY, $feed->json('sound_state.user_mode'));

        Auth::login($apprenantUser);
        $topbarHtml = view('layouts.tw._topbar')->render();
        $this->assertStringContainsString('data-aui-trainer-mute-badge', $topbarHtml);
        $this->assertStringContainsString('Muet · Formateur', $topbarHtml);
        $this->assertStringContainsString('Son coupé par votre formateur', $topbarHtml);
        $this->assertStringContainsString($formateurUser->name, $topbarHtml);

        $this->actingAs($apprenantUser)
            ->postJson(route('notifications.soundPreference'), [
                'sound_mode' => NotificationService::SOUND_MODE_ALL,
            ])
            ->assertForbidden()
            ->assertJsonPath('sound_state.muted_by_trainer', true);

        $this->actingAs($apprenantUser)
            ->postJson(route('notifications.soundPreference'), [
                'sound_volume' => 50,
            ])
            ->assertForbidden()
            ->assertJsonPath('sound_state.muted_by_trainer', true);

        // Quand le formateur réactive le son du groupe, la préférence personnelle est restaurée
        $this->actingAs($formateurUser)
            ->postJson(route('widgetUtilisateurs.groupeDashboard.notificationSound'), [
                'groupe_id' => $groupe->id,
                'is_notifications_sound_muted' => false,
            ])
            ->assertOk()
            ->assertJsonPath('summary.is_notifications_sound_muted', false);

        $this->actingAs($apprenantUser)
            ->getJson(route('notifications.getUserNotifications', ['json' => 1]))
            ->assertOk()
            ->assertJsonPath('sound_state.muted_by_trainer', false)
            ->assertJsonPath('sound_state.effective_muted', false)
            ->assertJsonPath('sound_state.effective_mode', NotificationService::SOUND_MODE_PRIORITY_ONLY);
    }

    public function test_user_can_update_sound_volume_and_validation_rejects_invalid_values(): void
    {
        $apprenant = $this->createUser('VOL', Role::APPRENANT_ROLE);

        // Mise à jour du volume seul
        $this->actingAs($apprenant)
            ->postJson(route('notifications.soundPreference'), [
                'sound_volume' => 45,
            ])
            ->assertOk()
            ->assertJsonPath('sound_state.sound_volume', 45)
            ->assertJsonPath('sound_state.user_mode', NotificationService::SOUND_MODE_ALL);

        // Mise à jour combinée mode + volume
        $this->actingAs($apprenant)
            ->postJson(route('notifications.soundPreference'), [
                'sound_mode' => NotificationService::SOUND_MODE_PRIORITY_ONLY,
                'sound_volume' => 80,
            ])
            ->assertOk()
            ->assertJsonPath('sound_state.sound_volume', 80)
            ->assertJsonPath('sound_state.user_mode', NotificationService::SOUND_MODE_PRIORITY_ONLY);

        $param = UserPackageParametre::where('user_id', $apprenant->id)
            ->where('package', NotificationService::PARAM_PACKAGE)
            ->firstOrFail();
        $this->assertSame(80, $param->parametres[NotificationService::PARAM_SOUND_VOLUME] ?? null);
        $this->assertSame(NotificationService::SOUND_MODE_PRIORITY_ONLY, $param->parametres[NotificationService::PARAM_SOUND_MODE] ?? null);

        // Rejets de validation (422)
        $this->actingAs($apprenant)
            ->postJson(route('notifications.soundPreference'), ['sound_volume' => 120])
            ->assertUnprocessable();

        $this->actingAs($apprenant)
            ->postJson(route('notifications.soundPreference'), ['sound_volume' => -5])
            ->assertUnprocessable();

        $this->actingAs($apprenant)
            ->postJson(route('notifications.soundPreference'), [])
            ->assertUnprocessable();
    }

    public function test_feed_version_short_circuits_unchanged_polls_and_invalidates_on_changes(): void
    {
        [$formateurUser, $apprenantUser, $groupe] = $this->createFormateurWithGroupeAndApprenant();

        // 1. Premier chargement complet
        $first = $this->actingAs($apprenantUser)
            ->getJson(route('notifications.getUserNotifications', ['json' => 1]))
            ->assertOk()
            ->assertJsonPath('changed', true);
        $v1 = (string) $first->json('v');
        $this->assertNotSame('', $v1);

        // 2. Poll avec la même version -> court-circuit léger (changed: false)
        $this->actingAs($apprenantUser)
            ->getJson(route('notifications.getUserNotifications', ['json' => 1, 'v' => $v1]))
            ->assertOk()
            ->assertExactJson([
                'changed' => false,
                'v' => $v1,
            ]);

        // 3. Création d'une notification -> invalide v1
        $notif = $this->notificationService->sendNotification(
            $apprenantUser->id,
            'Alerte Live Coding',
            'Passage en Live Coding imminent.',
            ['lien' => '/admin'],
            NotificationType::LIVE_CODING->value
        );

        $second = $this->actingAs($apprenantUser)
            ->getJson(route('notifications.getUserNotifications', ['json' => 1, 'v' => $v1]))
            ->assertOk()
            ->assertJsonPath('changed', true)
            ->assertJsonPath('unread_count', 1);
        $v2 = (string) $second->json('v');
        $this->assertNotSame($v1, $v2);

        // 4. Re-poll avec v2 -> court-circuit
        $this->actingAs($apprenantUser)
            ->getJson(route('notifications.getUserNotifications', ['json' => 1, 'v' => $v2]))
            ->assertOk()
            ->assertJsonPath('changed', false)
            ->assertJsonPath('v', $v2);

        // 5. Lecture -> invalide v2
        $this->actingAs($apprenantUser)
            ->postJson(route('notifications.markAsRead', ['id' => $notif->id]))
            ->assertOk();

        $third = $this->actingAs($apprenantUser)
            ->getJson(route('notifications.getUserNotifications', ['json' => 1, 'v' => $v2]))
            ->assertOk()
            ->assertJsonPath('changed', true)
            ->assertJsonPath('unread_count', 0);
        $v3 = (string) $third->json('v');
        $this->assertNotSame($v2, $v3);

        // 6. Changement volume -> invalide v3
        $this->actingAs($apprenantUser)
            ->postJson(route('notifications.soundPreference'), ['sound_volume' => 60])
            ->assertOk();

        $fourth = $this->actingAs($apprenantUser)
            ->getJson(route('notifications.getUserNotifications', ['json' => 1, 'v' => $v3]))
            ->assertOk()
            ->assertJsonPath('changed', true)
            ->assertJsonPath('sound_state.sound_volume', 60);
        $v4 = (string) $fourth->json('v');
        $this->assertNotSame($v3, $v4);

        // 7. Mute collectif formateur -> invalide v4
        $this->actingAs($formateurUser)
            ->postJson(route('widgetUtilisateurs.groupeDashboard.notificationSound'), [
                'groupe_id' => $groupe->id,
                'is_notifications_sound_muted' => true,
            ])
            ->assertOk();

        $fifth = $this->actingAs($apprenantUser)
            ->getJson(route('notifications.getUserNotifications', ['json' => 1, 'v' => $v4]))
            ->assertOk()
            ->assertJsonPath('changed', true)
            ->assertJsonPath('sound_state.muted_by_trainer', true);
        $this->assertNotSame($v4, (string) $fifth->json('v'));
    }
}
