<?php

namespace Tests\Feature\PkgNotification;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgFormation\Models\AnneeFormation;
use Modules\PkgFormation\Models\Filiere;
use Modules\PkgFormation\Models\Formateur;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Models\Notification;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgQcm\Models\AffectationQcmProjet;
use Modules\PkgQcm\Models\Qcm;
use Modules\PkgQcm\Services\AffectationQcmProjetService;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationProjets\Models\RealisationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Models\WorkflowTache;
use Modules\PkgRealisationTache\Services\CommentaireRealisationTacheService;
use Modules\PkgRealisationTache\Services\HistoriqueRealisationTacheService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;
use Modules\PkgRealisationTache\Services\TacheAffectationService;
use Tests\TestCase;

class LearnerNotificationTriggersTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (!Schema::hasTable('notifications') || !Schema::hasTable('realisation_taches')) {
            $this->markTestSkipped('Tables notifications ou realisation_taches non migrées.');
        }

        if (!Schema::hasColumn('notifications', 'priority') || !Schema::hasColumn('notifications', 'is_sound_alert')) {
            $this->markTestSkipped('Migration sonore 2026_12_29_000002 en attente d\'exécution.');
        }

        NotificationService::clearRequestDeduplication();
        app(ActiveRoleService::class)->clearCache();
    }

    private function createContextFixture(bool $isLiveCodingTask = false): array
    {
        $uid = Str::upper(Str::random(5));

        $formRole = Role::firstOrCreate(['name' => Role::FORMATEUR_ROLE, 'guard_name' => 'web'], ['reference' => Role::FORMATEUR_ROLE]);
        $appRole = Role::firstOrCreate(['name' => Role::APPRENANT_ROLE, 'guard_name' => 'web'], ['reference' => Role::APPRENANT_ROLE]);

        $formUser = User::create([
            'name' => 'Form ' . $uid,
            'email' => 'form-trig-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-FT-' . $uid,
            'must_change_password' => false,
        ]);
        $formUser->assignRole($formRole);
        Auth::login($formUser);

        $appUser = User::create([
            'name' => 'App ' . $uid,
            'email' => 'app-trig-' . strtolower($uid) . '@example.test',
            'password' => Hash::make('password'),
            'reference' => 'USR-AT-' . $uid,
            'must_change_password' => false,
        ]);
        $appUser->assignRole($appRole);

        $annee = AnneeFormation::first() ?? AnneeFormation::create([
            'titre' => '2026-2027-' . $uid,
            'date_debut' => '2026-09-01',
            'date_fin' => '2027-07-01',
            'reference' => 'ANN-TR-' . $uid,
        ]);
        $filiere = Filiere::first() ?? Filiere::create([
            'code' => 'FL-' . $uid,
            'nom' => 'Filière ' . $uid,
            'reference' => 'FL-TR-' . $uid,
        ]);

        $formateur = Formateur::create([
            'matricule' => 'MAT-FT-' . $uid,
            'nom' => 'Form',
            'prenom' => $uid,
            'email' => $formUser->email,
            'user_id' => $formUser->id,
            'reference' => 'FRM-TR-' . $uid,
        ]);

        $groupe = Groupe::create([
            'code' => 'GRP-' . $uid,
            'nom' => 'Groupe ' . $uid,
            'filiere_id' => $filiere->id,
            'annee_formation_id' => $annee->id,
            'reference' => 'GRP-TR-' . $uid,
        ]);

        $apprenant = Apprenant::create([
            'nom' => 'App',
            'prenom' => $uid,
            'nom_arab' => 'طالب',
            'prenom_arab' => $uid,
            'tele_num' => '0600000000',
            'sexe' => 'M',
            'matricule' => 'MAT-AT-' . $uid,
            'reference' => 'APP-TR-' . $uid,
            'actif' => true,
            'user_id' => $appUser->id,
        ]);
        $apprenant->groupes()->sync([$groupe->id]);

        $projet = Projet::create([
            'ordre' => 1,
            'filiere_id' => $filiere->id,
            'formateur_id' => $formateur->id,
            'groupe_id' => $groupe->id,
            'titre' => 'Projet ' . $uid,
            'travail_a_faire' => '<p>Travail</p>',
            'critere_de_travail' => '<p>Critère</p>',
            'reference' => 'PRJ-TR-' . $uid,
        ]);

        $tache = Tache::create([
            'ordre' => 1,
            'titre' => 'Tâche ' . $uid,
            'projet_id' => $projet->id,
            'is_live_coding_task' => $isLiveCodingTask,
            'reference' => 'TCH-TR-' . $uid,
        ]);

        $affectation = AffectationProjet::create([
            'projet_id' => $projet->id,
            'groupe_id' => $groupe->id,
            'annee_formation_id' => $annee->id,
            'date_debut' => now()->toDateString(),
            'date_fin' => now()->addDays(7)->toDateString(),
            'seuil_live_coding' => 50,
            'reference' => 'AFF-TR-' . $uid,
        ]);

        $tacheAffectation = TacheAffectation::firstOrCreate(
            [
                'tache_id' => $tache->id,
                'affectation_projet_id' => $affectation->id,
            ],
            [
                'seuil_live_coding' => 50,
                'pourcentage_realisation_cache' => 100,
                'reference' => 'TA-TR-' . $uid,
            ]
        );
        $tacheAffectation->update([
            'seuil_live_coding' => 50,
            'pourcentage_realisation_cache' => 100,
        ]);

        $realisationProjet = RealisationProjet::firstOrCreate(
            [
                'affectation_projet_id' => $affectation->id,
                'apprenant_id' => $apprenant->id,
            ],
            [
                'progression_execution_cache' => 0,
                'reference' => 'RP-TR-' . $uid,
            ]
        );

        $etatTodo = $this->resolveOrCreateEtat($formateur->id, 'TODO', 'À faire', false);
        $realisationTache = RealisationTache::firstOrCreate(
            [
                'tache_id' => $tache->id,
                'realisation_projet_id' => $realisationProjet->id,
            ],
            [
                'tache_affectation_id' => $tacheAffectation->id,
                'etat_realisation_tache_id' => $etatTodo->id,
                'reference' => 'RT-TR-' . $uid,
            ]
        );
        $realisationTache->update([
            'tache_affectation_id' => $tacheAffectation->id,
            'etat_realisation_tache_id' => $etatTodo->id,
        ]);

        // Purger les notifications générées pendant le setup (ex. affectation de projet)
        Notification::where('user_id', $appUser->id)->delete();
        NotificationService::clearRequestDeduplication();

        return [
            'uid' => $uid,
            'formUser' => $formUser->fresh(['roles', 'formateur']),
            'appUser' => $appUser->fresh(['roles', 'apprenant']),
            'formateur' => $formateur,
            'groupe' => $groupe,
            'projet' => $projet,
            'tache' => $tache,
            'affectation' => $affectation,
            'tacheAffectation' => $tacheAffectation,
            'realisationTache' => $realisationTache,
        ];
    }

    private function resolveOrCreateEtat(int $formateurId, string $code, string $nom, bool $formateurOnly = true): EtatRealisationTache
    {
        $wf = WorkflowTache::firstOrCreate(
            ['code' => $code],
            ['titre' => $nom, 'reference' => 'WF-' . $code]
        );

        return EtatRealisationTache::firstOrCreate(
            ['workflow_tache_id' => $wf->id, 'formateur_id' => $formateurId],
            [
                'nom' => $nom,
                'is_editable_only_by_formateur' => $formateurOnly,
                'reference' => 'ET-' . $code . '-' . $formateurId,
            ]
        );
    }

    public function test_live_coding_selection_manual_and_threshold_send_priority_notification(): void
    {
        $fx = $this->createContextFixture(true);
        $this->resolveOrCreateEtat($fx['formateur']->id, 'READY_FOR_LIVE_CODING', 'Prêt Live Coding');
        $etatToApprove = $this->resolveOrCreateEtat($fx['formateur']->id, 'TO_APPROVE', 'À valider', false);

        Auth::login($fx['formUser']);

        // 1. Sélection automatique au seuil (100% >= 50%)
        $fx['realisationTache']->update(['etat_realisation_tache_id' => $etatToApprove->id]);
        app(TacheAffectationService::class)->lancerLiveCodingSiEligible(
            $fx['tacheAffectation']->fresh(['tache', 'affectationProjet.projet'])
        );

        $notifs = Notification::where('user_id', $fx['appUser']->id)
            ->where('type', NotificationType::LIVE_CODING->value)
            ->get();

        $this->assertCount(1, $notifs);
        $this->assertSame(NotificationService::PRIORITY_HIGH, $notifs->first()->priority);
        $this->assertTrue((bool) $notifs->first()->is_sound_alert);

        // 2. Passage manuel en IN_LIVE_CODING (nouvelle requête après reset dédup)
        NotificationService::clearRequestDeduplication();
        $etatInLc = $this->resolveOrCreateEtat($fx['formateur']->id, 'IN_LIVE_CODING', 'En Live Coding');
        app(RealisationTacheService::class)->update($fx['realisationTache']->id, [
            'etat_realisation_tache_id' => $etatInLc->id,
            'is_live_coding' => true,
        ]);

        $this->assertSame(
            2,
            Notification::where('user_id', $fx['appUser']->id)
                ->where('type', NotificationType::LIVE_CODING->value)
                ->count()
        );
    }

    public function test_task_chat_notifies_once_per_unread_thread_updates_counter_and_ignores_legacy_remarques(): void
    {
        $fx = $this->createContextFixture();
        $chatService = app(CommentaireRealisationTacheService::class);
        $rt = $fx['realisationTache'];

        // L'ancien champ remarques_formateur ne doit plus envoyer de notification
        Auth::login($fx['formUser']);
        app(HistoriqueRealisationTacheService::class)->enregistrerChangement($rt, [
            'remarques_formateur' => 'Ancien feedback',
        ]);
        $this->assertSame(0, Notification::where('user_id', $fx['appUser']->id)->count());

        // 1er message du formateur -> crée 1 notification prioritaire
        $chatService->createMessageForRealisationTache($rt, $fx['formUser'], 'Regarde la ligne 12');
        $first = Notification::where('user_id', $fx['appUser']->id)->firstOrFail();
        $this->assertSame(NotificationType::COMMENTAIRE_TACHE->value, $first->type);
        $this->assertSame(NotificationService::PRIORITY_HIGH, $first->priority);
        $this->assertTrue((bool) $first->is_sound_alert);
        $this->assertSame(1, $first->data['unread_messages_count'] ?? null);

        // 2e message du formateur avant lecture -> met à jour la même notification sans dupliquer
        $chatService->createMessageForRealisationTache($rt, $fx['formUser'], 'Et corrige le return');
        $allAfterSecond = Notification::where('user_id', $fx['appUser']->id)->get();
        $this->assertCount(1, $allAfterSecond);
        $this->assertSame($first->id, $allAfterSecond->first()->id);
        $this->assertSame(2, $allAfterSecond->first()->data['unread_messages_count'] ?? null);
        $this->assertStringContainsString('2 nouveaux messages', $allAfterSecond->first()->title);

        // L'apprenant écrit lui-même -> zéro auto-notification
        $chatService->createMessageForRealisationTache($rt, $fx['appUser'], 'D\'accord merci');
        $this->assertCount(1, Notification::where('user_id', $fx['appUser']->id)->get());

        // Ouverture du chat par l'apprenant -> marque la notification comme lue
        $chatService->getMessagesForRealisationTache($rt, $fx['appUser']);
        $this->assertTrue((bool) $first->fresh()->is_read);

        // Message suivant après lecture -> crée une nouvelle notification non lue
        $chatService->createMessageForRealisationTache($rt, $fx['formUser'], 'Parfait, c\'est bon maintenant');
        $this->assertSame(2, Notification::where('user_id', $fx['appUser']->id)->count());
        $this->assertSame(1, Notification::where('user_id', $fx['appUser']->id)->where('is_read', false)->count());
    }

    public function test_not_validated_and_revision_notify_learner_while_approved_does_not(): void
    {
        $fx = $this->createContextFixture();
        $rtService = app(RealisationTacheService::class);
        $etatApproved = $this->resolveOrCreateEtat($fx['formateur']->id, 'APPROVED', 'Validée');
        $etatValideIntermediaire = $this->resolveOrCreateEtat($fx['formateur']->id, 'VALIDE_INTERMEDIAIRE', 'Validée intermédiaire');
        $etatRevision = $this->resolveOrCreateEtat($fx['formateur']->id, 'REVISION_NECESSAIRE', 'À revoir', false);
        $etatNotValidated = $this->resolveOrCreateEtat($fx['formateur']->id, 'NOT_VALIDATED', 'Non validée');

        Auth::login($fx['formUser']);

        // Validation normale -> aucune notification
        $rtService->update($fx['realisationTache']->id, ['etat_realisation_tache_id' => $etatValideIntermediaire->id]);
        NotificationService::clearRequestDeduplication();
        $rtService->update($fx['realisationTache']->id, ['etat_realisation_tache_id' => $etatApproved->id]);
        $this->assertSame(0, Notification::where('user_id', $fx['appUser']->id)->count());

        // Révision demandée -> notification prioritaire
        NotificationService::clearRequestDeduplication();
        $rtService->update($fx['realisationTache']->id, ['etat_realisation_tache_id' => $etatRevision->id]);
        $this->assertSame(
            1,
            Notification::where('user_id', $fx['appUser']->id)
                ->where('type', NotificationType::REVISION_TACHE->value)
                ->where('is_sound_alert', true)
                ->count()
        );

        // Tâche non validée -> notification prioritaire
        NotificationService::clearRequestDeduplication();
        $rtService->update($fx['realisationTache']->id, ['etat_realisation_tache_id' => $etatNotValidated->id]);
        $this->assertSame(
            1,
            Notification::where('user_id', $fx['appUser']->id)
                ->where('type', NotificationType::TACHE_REJETEE->value)
                ->where('is_sound_alert', true)
                ->count()
        );
    }

    public function test_accompagnement_pause_and_published_qcm_send_expected_notifications(): void
    {
        $fx = $this->createContextFixture();
        $rtService = app(RealisationTacheService::class);
        $this->resolveOrCreateEtat($fx['formateur']->id, 'PAUSED', 'En pause', false);

        Auth::login($fx['formUser']);

        // Mise en pause depuis widget -> Normale (is_sound_alert = false)
        $rtService->mettreEnPauseDepuisWidget($fx['realisationTache']->id, $fx['formUser']);
        $pauseNotif = Notification::where('user_id', $fx['appUser']->id)
            ->where('type', NotificationType::TACHE_EN_PAUSE->value)
            ->firstOrFail();
        $this->assertFalse((bool) $pauseNotif->is_sound_alert);

        // Accompagnement traité -> Prioritaire (is_sound_alert = true)
        NotificationService::clearRequestDeduplication();
        $rtService->marquerAccompagnementTraite($fx['realisationTache']->id, $fx['formUser']);
        $accNotif = Notification::where('user_id', $fx['appUser']->id)
            ->where('type', NotificationType::ACCOMPAGNEMENT_TRAITE->value)
            ->firstOrFail();
        $this->assertTrue((bool) $accNotif->is_sound_alert);

        // QCM publié assigné au groupe -> Normale (is_sound_alert = false)
        $qcm = Qcm::create([
            'titre' => 'QCM ' . $fx['uid'],
            'duree_minutes' => 15,
            'is_publie' => true,
            'formateur_id' => $fx['formateur']->id,
            'reference' => 'QCM-TR-' . $fx['uid'],
        ]);
        app(AffectationQcmProjetService::class)->create([
            'qcm_id' => $qcm->id,
            'affectation_projet_id' => $fx['affectation']->id,
            'date_affectation' => now(),
            'reference' => 'AQP-TR-' . $fx['uid'],
        ]);

        $qcmNotif = Notification::where('user_id', $fx['appUser']->id)
            ->where('type', NotificationType::QCM_ASSIGNE->value)
            ->firstOrFail();
        $this->assertFalse((bool) $qcmNotif->is_sound_alert);
    }
}
