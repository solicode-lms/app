<?php

namespace Modules\PkgRealisationTache\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Modules\Core\Services\Concerns\HasChatTypingTrait;
use Modules\Core\Services\UserPackageParametreService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\CommentaireRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\Base\BaseCommentaireRealisationTacheService;
use Modules\PkgRealisationTache\Services\Traits\CommentaireRealisationTache\CommentaireRealisationTacheBulkTrait;

/**
 * Service métier pour les échanges (chat) liés à une RealisationTache.
 */
class CommentaireRealisationTacheService extends BaseCommentaireRealisationTacheService
{
    use HasChatTypingTrait;
    use CommentaireRealisationTacheBulkTrait;

    public const TYPING_CHANNEL = 'realisation_tache_chat';
    public const PARAM_PACKAGE = 'PkgRealisationTache';
    public const CHAT_AUTO_REVISION_KEY = 'chat_auto_revision';

    /**
     * Indique si l'utilisateur courant peut activer/appliquer la révision nécessaire depuis le chat.
     */
    public function canManageChatRevision(?User $user): bool
    {
        return (bool) ($user && $user->hasAnyRole([
            Role::FORMATEUR_ROLE,
            Role::ADMIN_FORMATEUR_ROLE,
            Role::RESPONSABLE_FORMATION_ROLE,
            'root',
        ]));
    }

    /**
     * Retourne la préférence BDD du formateur (passage auto en révision nécessaire depuis le chat).
     */
    public function getChatAutoRevisionPreference(?User $user): bool
    {
        if (!$this->canManageChatRevision($user)) {
            return false;
        }

        return (bool) app(UserPackageParametreService::class)->getParametre(
            (int) $user->id,
            self::PARAM_PACKAGE,
            self::CHAT_AUTO_REVISION_KEY,
            false
        );
    }

    /**
     * Enregistre en base de données (`user_package_parametres`) la préférence du formateur pour le chat.
     *
     * @throws AuthorizationException
     */
    public function setChatAutoRevisionPreference(?User $user, bool $enabled): bool
    {
        if (!$this->canManageChatRevision($user)) {
            throw new AuthorizationException(__('Seul un formateur peut modifier ce paramètre de révision.'));
        }

        app(UserPackageParametreService::class)->setParametres(
            (int) $user->id,
            self::PARAM_PACKAGE,
            [self::CHAT_AUTO_REVISION_KEY => $enabled]
        );

        return $enabled;
    }

    /**
     * Indique si la tâche peut être proposée/passée en état `REVISION_NECESSAIRE` depuis le chat.
     */
    public function canProposeRevisionForTask(RealisationTache $realisationTache, ?User $user): bool
    {
        if (!$this->canManageChatRevision($user)) {
            return false;
        }

        $realisationTache->loadMissing('etatRealisationTache.workflowTache');
        $workflowCode = $realisationTache->etatRealisationTache?->workflowTache?->code;

        return !in_array($workflowCode, [
            WorkflowTacheEnum::REVISION_NECESSAIRE->value,
            WorkflowTacheEnum::APPROVED->value,
            WorkflowTacheEnum::NOT_VALIDATED->value,
            WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value,
        ], true);
    }

    /**
     * Passe la tâche en état `REVISION_NECESSAIRE` depuis le chat si elle n'est pas déjà en révision ou dans un état final.
     *
     * @return array{changed: bool, realisation_tache: RealisationTache, etat_realisation_tache_id: ?int, workflow_code: ?string}
     * @throws AuthorizationException
     */
    public function applyRevisionFromChat(RealisationTache $realisationTache, User $user): array
    {
        $this->assertCanAccessChat($realisationTache, $user);

        if (!$this->canManageChatRevision($user)) {
            throw new AuthorizationException(__('Seul un formateur peut passer une tâche en révision nécessaire.'));
        }

        $realisationTache->loadMissing('etatRealisationTache.workflowTache', 'realisationProjet.affectationProjet.projet');
        $currentCode = $realisationTache->etatRealisationTache?->workflowTache?->code;

        if (!$this->canProposeRevisionForTask($realisationTache, $user)) {
            return [
                'changed' => false,
                'realisation_tache' => $realisationTache,
                'etat_realisation_tache_id' => $realisationTache->etat_realisation_tache_id
                    ? (int) $realisationTache->etat_realisation_tache_id
                    : null,
                'workflow_code' => $currentCode,
            ];
        }

        $formateurId = $realisationTache->realisationProjet?->affectationProjet?->projet?->formateur_id
            ?? $user->formateur?->id;

        $rtService = app(RealisationTacheService::class);
        $etatRevision = $rtService->resolveOrCreateEtatRevision($formateurId ? (int) $formateurId : null);

        $updated = $rtService->update((int) $realisationTache->id, [
            'etat_realisation_tache_id' => (int) $etatRevision->id,
        ]);

        $resolvedRt = $updated instanceof RealisationTache
            ? $updated
            : (RealisationTache::with('etatRealisationTache.workflowTache')->find($realisationTache->id) ?? $realisationTache);

        return [
            'changed' => true,
            'realisation_tache' => $resolvedRt,
            'etat_realisation_tache_id' => (int) $etatRevision->id,
            'workflow_code' => WorkflowTacheEnum::REVISION_NECESSAIRE->value,
        ];
    }
    /**
     * Vérifie la garde `must_change_password` et le contrôle d'accès au chat de la tâche.
     *
     * @throws AuthorizationException
     */
    public function assertCanAccessChat(RealisationTache $realisationTache, ?User $user): void
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if (!session()->has('impersonated_by_id') && $user->must_change_password) {
            throw new AuthorizationException(__('Vous devez changer votre mot de passe avant d’accéder à l’application.'));
        }

        if ($user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'])) {
            return;
        }

        $realisationTache->loadMissing('realisationProjet.apprenant');
        $ownerUserId = $realisationTache->realisationProjet?->apprenant?->user_id;

        if ($user->hasRole(Role::APPRENANT_ROLE) && $ownerUserId !== null && (int) $ownerUserId === (int) $user->id) {
            return;
        }

        throw new AuthorizationException(__('Vous n’êtes pas autorisé à accéder aux messages de cette tâche.'));
    }

    /**
     * Retourne la liste chronologique des messages d'une réalisation de tâche.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getMessagesForRealisationTache(RealisationTache $realisationTache, User $user): array
    {
        $this->assertCanAccessChat($realisationTache, $user);
        $realisationTache->loadMissing('realisationProjet.apprenant:id,user_id');
        if ((int) ($realisationTache->realisationProjet?->apprenant?->user_id ?? 0) === (int) $user->id) {
            app(NotificationService::class)->markTaskChatNotificationsRead((int) $user->id, (int) $realisationTache->id);
        }
        $pinnedFeedbackText = $this->getPinnedFeedbackText($realisationTache);

        return CommentaireRealisationTache::query()
            ->setEagerLoads([])
            ->with([
                'formateur' => static fn ($q) => $q->setEagerLoads([])->select(['id', 'nom', 'prenom', 'user_id']),
                'apprenant' => static fn ($q) => $q->setEagerLoads([])->select(['id', 'nom', 'prenom', 'user_id']),
            ])
            ->where('realisation_tache_id', $realisationTache->id)
            ->orderByRaw('COALESCE(dateCommentaire, created_at) asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (CommentaireRealisationTache $msg) => $this->serializeChatMessage($msg, $user, $pinnedFeedbackText))
            ->values()
            ->all();
    }

    /**
     * Retourne le feedback principal actuel (texte normalisé) enregistré sur la réalisation de tâche.
     */
    public function getPinnedFeedbackText(RealisationTache $realisationTache): ?string
    {
        $raw = $realisationTache->remarques_formateur;
        if ($raw === null) {
            return null;
        }

        $clean = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) $raw), ENT_QUOTES, 'UTF-8')) ?? '');

        return $clean !== '' ? $clean : null;
    }

    /**
     * Permet au formateur de fixer (ou retirer) un message du chat comme feedback principal de la tâche.
     *
     * @return array{realisation_tache: RealisationTache, pinned_feedback: ?string, messages: array<int, array<string, mixed>>}
     * @throws AuthorizationException
     */
    public function pinMessageAsFeedback(
        RealisationTache $realisationTache,
        CommentaireRealisationTache $message,
        User $user
    ): array {
        $this->assertCanAccessChat($realisationTache, $user);

        if (!$user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root'])) {
            throw new AuthorizationException(__('Seul un formateur peut fixer un message comme feedback principal.'));
        }

        if ((int) $message->realisation_tache_id !== (int) $realisationTache->id) {
            abort(404);
        }

        $currentFeedback = $this->getPinnedFeedbackText($realisationTache);
        $messageText = trim((string) $message->commentaire);

        if ($currentFeedback !== null && $currentFeedback === $messageText) {
            $realisationTache->remarques_formateur = null;
        } else {
            $realisationTache->remarques_formateur = $messageText;
        }
        $realisationTache->save();

        return [
            'realisation_tache' => $realisationTache->fresh() ?? $realisationTache,
            'pinned_feedback' => $this->getPinnedFeedbackText($realisationTache),
            'messages' => $this->getMessagesForRealisationTache($realisationTache, $user),
        ];
    }

    /**
     * Enregistre ou efface l'état « en train d'écrire » de l'utilisateur (TTL 4 secondes).
     *
     * @throws AuthorizationException
     */
    public function markTypingStatus(RealisationTache $realisationTache, User $user, bool $typing): void
    {
        $this->assertCanAccessChat($realisationTache, $user);
        $this->markChatTypingStatus(self::TYPING_CHANNEL, (int) $realisationTache->id, $user, $typing);
    }

    /**
     * Retourne les utilisateurs actifs en train d'écrire (hors utilisateur courant).
     *
     * @return array<int, array{id: int, name: string}>
     * @throws AuthorizationException
     */
    public function getActiveTypingUsers(RealisationTache $realisationTache, User $currentUser): array
    {
        $this->assertCanAccessChat($realisationTache, $currentUser);

        return $this->getChatActiveTypingUsers(self::TYPING_CHANNEL, (int) $realisationTache->id, $currentUser);
    }

    /**
     * Crée un message dans le fil de discussion de la tâche.
     *
     * @return array<string, mixed>
     */
    public function createMessageForRealisationTache(RealisationTache $realisationTache, User $user, string $commentaire): array
    {
        $this->assertCanAccessChat($realisationTache, $user);

        $isFormateurSide = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root']);
        $formateurId = $isFormateurSide ? $user->formateur?->id : null;
        $apprenantId = !$isFormateurSide ? ($realisationTache->realisationProjet?->apprenant_id ?? $user->apprenant?->id) : null;

        $now = now();
        $message = new CommentaireRealisationTache();
        $message->commentaire = trim($commentaire);
        $message->dateCommentaire = $now;
        $message->reference = 'msg-' . $realisationTache->id . '-' . Str::uuid();
        $message->realisation_tache_id = $realisationTache->id;
        $message->formateur_id = $formateurId;
        $message->apprenant_id = $apprenantId;
        $message->created_at = $now;
        $message->updated_at = $now;
        $message->save();

        $message->load(['formateur', 'apprenant']);

        if ($isFormateurSide) {
            $realisationTache->loadMissing(['tache:id,titre', 'realisationProjet.apprenant:id,user_id']);
            $apprenantUserId = $realisationTache->realisationProjet?->apprenant?->user_id;
            if ($apprenantUserId) {
                $tacheTitre = (string) ($realisationTache->tache?->titre ?? __('Tâche'));
                app(NotificationService::class)->notifyTaskChatThreadSafe(
                    (int) $apprenantUserId,
                    (int) $realisationTache->id,
                    $tacheTitre,
                    Str::limit((string) $message->commentaire, 120),
                    NotificationService::realisationTacheLink((int) $realisationTache->id)
                );
            }
        }

        return $this->serializeChatMessage($message, $user, $this->getPinnedFeedbackText($realisationTache));
    }

    /**
     * Met à jour un message (strictement réservé à son auteur).
     *
     * @return array<string, mixed>
     * @throws AuthorizationException
     */
    public function updateMessageForRealisationTache(
        RealisationTache $realisationTache,
        CommentaireRealisationTache $message,
        User $user,
        string $commentaire
    ): array {
        $this->assertCanAccessChat($realisationTache, $user);

        if ((int) $message->realisation_tache_id !== (int) $realisationTache->id) {
            abort(404);
        }

        if (!$this->isMessageAuthor($message, $user)) {
            throw new AuthorizationException(__('Seul l’auteur du message peut le modifier.'));
        }

        $message->commentaire = trim($commentaire);
        $message->updated_at = $this->nextEditedTimestamp($message->created_at);
        $message->save();

        $message->load(['formateur', 'apprenant']);

        $isFormateurSide = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root']);
        if ($isFormateurSide) {
            $realisationTache->loadMissing(['tache:id,titre', 'realisationProjet.apprenant:id,user_id']);
            $apprenantUserId = $realisationTache->realisationProjet?->apprenant?->user_id;
            if ($apprenantUserId) {
                $tacheTitre = (string) ($realisationTache->tache?->titre ?? __('Tâche'));
                app(NotificationService::class)->notifyTaskChatThreadSafe(
                    (int) $apprenantUserId,
                    (int) $realisationTache->id,
                    $tacheTitre,
                    Str::limit((string) $message->commentaire, 120),
                    NotificationService::realisationTacheLink((int) $realisationTache->id)
                );
            }
        }

        return $this->serializeChatMessage($message, $user, $this->getPinnedFeedbackText($realisationTache));
    }

    /**
     * Supprime un message (strictement réservé à son auteur).
     *
     * @throws AuthorizationException
     */
    public function deleteMessageForRealisationTache(
        RealisationTache $realisationTache,
        CommentaireRealisationTache $message,
        User $user
    ): void {
        $this->assertCanAccessChat($realisationTache, $user);

        if ((int) $message->realisation_tache_id !== (int) $realisationTache->id) {
            abort(404);
        }

        if (!$this->isMessageAuthor($message, $user)) {
            throw new AuthorizationException(__('Seul l’auteur du message peut le supprimer.'));
        }

        $message->delete();
    }

    /**
     * Détermine si l'utilisateur courant est l'auteur strict du message.
     */
    protected function isMessageAuthor(CommentaireRealisationTache $message, User $user): bool
    {
        if ($message->apprenant_id !== null) {
            return $user->apprenant !== null
                && (int) $message->apprenant_id === (int) $user->apprenant->id;
        }

        if ($message->formateur_id !== null) {
            return $user->formateur !== null
                && (int) $message->formateur_id === (int) $user->formateur->id;
        }

        return $user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root'])
            && $user->formateur === null
            && $user->apprenant === null;
    }

    /**
     * Formate un message pour l'UI WhatsApp-like.
     *
     * @return array<string, mixed>
     */
    protected function serializeChatMessage(
        CommentaireRealisationTache $message,
        User $user,
        ?string $pinnedFeedbackText = null
    ): array {
        $isApprenantMsg = $message->apprenant_id !== null && $message->formateur_id === null;
        $senderRole = $isApprenantMsg ? 'apprenant' : 'formateur';

        if ($isApprenantMsg) {
            $fullName = $message->apprenant
                ? trim(($message->apprenant->nom ?? '') . ' ' . ($message->apprenant->prenom ?? ''))
                : '';
            $senderName = $fullName !== '' ? $fullName : __('Apprenant');
        } else {
            $fullName = $message->formateur
                ? trim(($message->formateur->nom ?? '') . ' ' . ($message->formateur->prenom ?? ''))
                : '';
            $senderName = $fullName !== '' ? $fullName : __('Formateur');
        }

        $dateParts = $this->formatChatDateParts($message->dateCommentaire ?? $message->created_at);

        $isMine = $this->isMessageAuthor($message, $user);
        $isEdited = $this->isChatMessageEdited($message->created_at, $message->updated_at);
        $isFormateurActor = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root']);
        $isPinnedFeedback = $pinnedFeedbackText !== null
            && $pinnedFeedbackText !== ''
            && $pinnedFeedbackText === trim((string) $message->commentaire);

        return [
            'id' => (int) $message->id,
            'commentaire' => (string) $message->commentaire,
            'contenu' => (string) $message->commentaire,
            'sender_role' => $senderRole,
            'sender_name' => $senderName,
            'date_label' => $dateParts['date_label'],
            'time_label' => $dateParts['time_label'],
            'is_mine' => $isMine,
            'is_edited' => $isEdited,
            'can_edit' => $isMine,
            'can_delete' => $isMine,
            'can_pin_feedback' => $isFormateurActor,
            'is_pinned_feedback' => $isPinnedFeedback,
        ];
    }
}
