<?php

namespace Tests\Feature\PkgNotification;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCompetences\Models\Chapitre;
use Modules\PkgCompetences\Models\Competence;
use Modules\PkgCompetences\Models\MicroCompetence;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgFormation\Models\Module;
use Modules\PkgNotification\Models\Discussion;
use Modules\PkgNotification\Models\DiscussionMessage;
use Modules\PkgSessions\Models\AlignementUa;
use Modules\PkgSessions\Models\SessionFormation;
use Tests\TestCase;

class GenericDiscussionChatTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app(ActiveRoleService::class)->clearCache();
    }

    private function createDiscussionFixtures(): array
    {
        $uid = Str::upper(Str::random(5));

        $formRole = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $adminFormRole = Role::firstOrCreate(['name' => Role::ADMIN_FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::ADMIN_FORMATEUR_ROLE]);
        $appRole = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

        $formateur1User = User::create([
            'name' => 'Formateur Un ' . $uid,
            'email' => 'form1-disc-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F1D-' . $uid,
            'must_change_password' => false,
        ]);
        $formateur1User->assignRole($formRole);

        $formateur2User = User::create([
            'name' => 'Formateur Deux ' . $uid,
            'email' => 'form2-disc-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-F2D-' . $uid,
            'must_change_password' => false,
        ]);
        $formateur2User->assignRole($formRole);

        $adminFormateurUser = User::create([
            'name' => 'Admin Formateur ' . $uid,
            'email' => 'admform-disc-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-AFD-' . $uid,
            'must_change_password' => false,
        ]);
        $adminFormateurUser->assignRole($adminFormRole);

        $apprenantUser = User::create([
            'name' => 'Apprenant ' . $uid,
            'email' => 'app-disc-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-APD-' . $uid,
            'must_change_password' => false,
        ]);
        $apprenantUser->assignRole($appRole);

        Formateur::create([
            'matricule' => 'MAT-F1-' . $uid,
            'nom' => 'Alami',
            'prenom' => 'Karim',
            'email' => $formateur1User->email,
            'user_id' => $formateur1User->id,
            'reference' => 'FRM-1D-' . $uid,
        ]);

        Formateur::create([
            'matricule' => 'MAT-F2-' . $uid,
            'nom' => 'Bennis',
            'prenom' => 'Salma',
            'email' => $formateur2User->email,
            'user_id' => $formateur2User->id,
            'reference' => 'FRM-2D-' . $uid,
        ]);

        $annee = AnneeFormation::first() ?? AnneeFormation::create([
            'titre' => '2026-2027-' . $uid,
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-01',
            'reference' => 'ANN-D-' . $uid,
        ]);
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FLD-' . $uid,
            'nom' => 'Filière ' . $uid,
            'reference' => 'FLD-' . $uid,
        ]);

        $session = SessionFormation::create([
            'code' => 'S-' . $uid,
            'titre' => 'Session ' . $uid,
            'ordre' => 99,
            'objectifs_pedagogique' => 'Objectifs test',
            'titre_prototype' => 'Proto ' . $uid,
            'description_prototype' => 'Desc proto',
            'titre_projet' => 'Projet ' . $uid,
            'description_projet' => 'Desc projet',
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'SESS-D-' . $uid,
        ]);

        $module = Module::first() ?? Module::create([
            'code' => 'MOD-' . $uid,
            'nom' => 'Module ' . $uid,
            'filiere_id' => $filiere->id,
            'reference' => 'MOD-D-' . $uid,
        ]);
        $competence = Competence::first() ?? Competence::create([
            'code' => 'CMP-' . $uid,
            'nom' => 'Competence ' . $uid,
            'module_id' => $module->id,
            'reference' => 'CMP-D-' . $uid,
        ]);
        $micro = MicroCompetence::first() ?? MicroCompetence::create([
            'code' => 'MC-' . $uid,
            'titre' => 'Micro ' . $uid,
            'competence_id' => $competence->id,
            'reference' => 'MC-D-' . $uid,
        ]);
        $ua = UniteApprentissage::create([
            'code' => 'UA-D-' . $uid,
            'nom' => 'UA Test ' . $uid,
            'type_ua' => 'ua-tuto',
            'ordre' => 1,
            'micro_competence_id' => $micro->id,
            'reference' => 'UA-D-' . $uid,
        ]);
        AlignementUa::create([
            'ordre' => 1,
            'unite_apprentissage_id' => $ua->id,
            'session_formation_id' => $session->id,
            'reference' => 'AL-D-' . $uid,
        ]);
        $chapitre = Chapitre::create([
            'code' => 'CH-D-' . $uid,
            'nom' => 'Tutoriel Test ' . $uid,
            'ordre' => 1,
            'duree_en_heure' => 2,
            'isOfficiel' => true,
            'unite_apprentissage_id' => $ua->id,
            'reference' => 'CH-D-' . $uid,
        ]);

        return compact('formateur1User', 'formateur2User', 'adminFormateurUser', 'apprenantUser', 'session', 'ua', 'chapitre');
    }

    public function test_formateurs_and_admin_formateur_can_discuss_session_ua_and_chapitre_with_typing_and_edit_badge(): void
    {
        $fx = $this->createDiscussionFixtures();

        // 1. Formateur 1 ouvre une discussion sur un aspect de la SessionFormation avec premier message
        $createRes = $this->actingAs($fx['formateur1User'])
            ->postJson(route('discussions.storeContextual'), [
                'discussable_type' => 'session_formation',
                'discussable_id' => $fx['session']->id,
                'context_type' => 'session_formation',
                'context_id' => $fx['session']->id,
                'aspect' => 'prototype',
                'titre' => 'Préciser les contraintes du prototype',
                'premier_message' => 'Bonjour, le prototype demande-t-il une API REST ?',
            ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.aspect', 'prototype')
            ->assertJsonPath('data.messages_count', 1);

        $discussionId = (int) $createRes->json('data.id');

        // 2. Formateur 2 ouvre une discussion sur un Chapitre dans le contexte de la session
        $this->actingAs($fx['formateur2User'])
            ->postJson(route('discussions.storeContextual'), [
                'discussable_type' => 'chapitre',
                'discussable_id' => $fx['chapitre']->id,
                'context_type' => 'session_formation',
                'context_id' => $fx['session']->id,
                'aspect' => 'tutoriel',
                'titre' => 'Lien cassé sur le tutoriel',
            ])
            ->assertStatus(201);

        // 3. Le workspace sur SessionFormation remonte bien les 2 fils + options (Session, UA, Chapitre)
        $wsRes = $this->actingAs($fx['adminFormateurUser'])
            ->getJson(route('discussions.workspace', [
                'context_type' => 'session_formation',
                'context_id' => $fx['session']->id,
            ]));

        $wsRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data.discussions');

        $targetAliases = collect($wsRes->json('data.target_options'))->pluck('alias')->all();
        $this->assertContains('session_formation', $targetAliases);
        $this->assertContains('unite_apprentissage', $targetAliases);
        $this->assertContains('chapitre', $targetAliases);

        // 4. Indicateur « en train d'écrire » : Formateur 1 écrit -> visible par Formateur 2, invisible pour Formateur 1
        $this->actingAs($fx['formateur1User'])
            ->postJson(route('discussions.messages.typing', ['discussion' => $discussionId]), ['typing' => true])
            ->assertOk();

        $this->actingAs($fx['formateur2User'])
            ->getJson(route('discussions.messages.index', ['discussion' => $discussionId]))
            ->assertOk()
            ->assertJsonCount(1, 'typing_users')
            ->assertJsonPath('typing_users.0.name', 'Alami Karim');

        $this->actingAs($fx['formateur1User'])
            ->getJson(route('discussions.messages.index', ['discussion' => $discussionId]))
            ->assertOk()
            ->assertJsonCount(0, 'typing_users');

        // 5. Formateur 2 répond, puis modifie son message -> is_edited === true ; Formateur 1 ne peut pas le modifier (403)
        $msgRes = $this->actingAs($fx['formateur2User'])
            ->postJson(route('discussions.messages.store', ['discussion' => $discussionId]), [
                'contenu' => 'Oui, on peut prévoir une API JSON.',
            ]);
        $msgRes->assertStatus(201)
            ->assertJsonPath('data.is_edited', false)
            ->assertJsonPath('data.can_edit', true);

        $msgId = (int) $msgRes->json('data.id');

        $this->actingAs($fx['formateur1User'])
            ->patchJson(route('discussions.messages.update', ['discussion' => $discussionId, 'message' => $msgId]), [
                'contenu' => 'Tentative modification tiers',
            ])
            ->assertStatus(403);

        $this->actingAs($fx['formateur2User'])
            ->patchJson(route('discussions.messages.update', ['discussion' => $discussionId, 'message' => $msgId]), [
                'contenu' => 'Oui, prévoyons une API REST JSON.',
            ])
            ->assertOk()
            ->assertJsonPath('data.is_edited', true)
            ->assertJsonPath('data.contenu', 'Oui, prévoyons une API REST JSON.');

        // 6. Admin-Formateur change le statut de la discussion en `integree`
        $this->actingAs($fx['adminFormateurUser'])
            ->patchJson(route('discussions.updateStatut', ['discussion' => $discussionId]), [
                'statut' => 'integree',
            ])
            ->assertOk()
            ->assertJsonPath('data.statut', 'integree');

        // 7. Un apprenant ne peut pas accéder aux discussions inter-formateurs (403)
        $this->actingAs($fx['apprenantUser'])
            ->getJson(route('discussions.messages.index', ['discussion' => $discussionId]))
            ->assertStatus(403);

        // 8. La vue Blade du workspace répond 200
        $this->actingAs($fx['adminFormateurUser'])
            ->get(route('discussions.workspace', [
                'context_type' => 'session_formation',
                'context_id' => $fx['session']->id,
            ]))
            ->assertOk()
            ->assertSee('activeUiDiscussionPanel');

        $this->assertDatabaseHas('discussions', ['id' => $discussionId, 'statut' => 'integree']);
        $this->assertDatabaseHas('discussion_messages', ['id' => $msgId, 'contenu' => 'Oui, prévoyons une API REST JSON.']);
    }

    public function test_gapp_native_discussions_and_discussable_attributes_are_resolved_and_rendered(): void
    {
        $service = app(\Modules\PkgNotification\Services\DiscussionService::class);

        $sessionCfg = $service->resolveTargetConfig(SessionFormation::class);
        $this->assertNotNull($sessionCfg);
        $sessionAspectIds = array_column($sessionCfg['aspects'], 'id');
        $this->assertContains('objectifs_pedagogique', $sessionAspectIds);
        $this->assertContains('titre_prototype', $sessionAspectIds);
        $this->assertContains('titre_projet', $sessionAspectIds);

        $articleCfg = $service->resolveTargetConfig(\Modules\PkgBlog\Models\Article::class);
        $this->assertNotNull($articleCfg);
        $this->assertContains('titre', array_column($articleCfg['aspects'], 'id'));

        $modalHtml = \Illuminate\Support\Facades\Blade::render(
            '<x-ui.discussion-modal id="test-disc-modal" name="test-disc" channel="article" default-type="Modules\\PkgBlog\\Models\\Article" />'
        );
        $this->assertStringContainsString('activeUiDiscussionModal', $modalHtml);
        $this->assertStringContainsString('gapp:open-discussions', $modalHtml);
        $this->assertStringContainsString('activeUiDiscussionPanel', $modalHtml);
    }
}
