<?php

namespace Modules\PkgNotification\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Modules\Core\Services\Concerns\HasChatTypingTrait;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgNotification\Models\Discussion;
use Modules\PkgNotification\Models\DiscussionMessage;
use Modules\PkgNotification\Services\Base\BaseDiscussionMessageService;

/**
 * Service métier des messages de discussion (chat temps réel WhatsApp-like générique).
 *
 * @gapp-version V3
 */
class DiscussionMessageService extends BaseDiscussionMessageService
{
    use HasChatTypingTrait;

    public const TYPING_CHANNEL = 'generic_discussion_chat';

    protected array $index_with_relations = ['discussion', 'user'];

    /**
     * Retourne les messages chronologiques d'une discussion.
     *
     * @return array<int, array<string, mixed>>
     * @throws AuthorizationException
     */
    public function getMessagesForDiscussion(Discussion $discussion, User $user): array
    {
        app(DiscussionService::class)->assertCanAccessDiscussion($discussion, $user);

        return DiscussionMessage::query()
            ->with(['user.formateur', 'user.apprenant', 'user.roles'])
            ->where('discussion_id', $discussion->id)
            ->orderBy('created_at', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (DiscussionMessage $msg) => $this->serializeMessage($msg, $user))
            ->values()
            ->all();
    }

    /**
     * Enregistre le statut « en train d'écrire » de l'utilisateur courant (TTL 4s).
     *
     * @throws AuthorizationException
     */
    public function markTyping(Discussion $discussion, User $user, bool $typing): void
    {
        app(DiscussionService::class)->assertCanAccessDiscussion($discussion, $user);
        $this->markChatTypingStatus(self::TYPING_CHANNEL, (int) $discussion->id, $user, $typing);
    }

    /**
     * Retourne la liste des autres participants actuellement en train d'écrire.
     *
     * @return array<int, array{id: int, name: string}>
     * @throws AuthorizationException
     */
    public function getActiveTypingUsers(Discussion $discussion, User $user): array
    {
        app(DiscussionService::class)->assertCanAccessDiscussion($discussion, $user);

        return $this->getChatActiveTypingUsers(self::TYPING_CHANNEL, (int) $discussion->id, $user);
    }

    /**
     * Ajoute un message dans une discussion.
     *
     * @return array<string, mixed>
     * @throws AuthorizationException
     */
    public function createMessage(Discussion $discussion, User $user, string $contenu): array
    {
        app(DiscussionService::class)->assertCanAccessDiscussion($discussion, $user);

        $now = now()->startOfSecond();
        $message = new DiscussionMessage();
        $message->reference = 'DMSG-' . $discussion->id . '-' . Str::uuid();
        $message->discussion_id = (int) $discussion->id;
        $message->user_id = (int) $user->id;
        $message->contenu = trim($contenu);
        $message->created_at = $now;
        $message->updated_at = $now;
        $message->save();

        $discussion->touch();
        $this->markChatTypingStatus(self::TYPING_CHANNEL, (int) $discussion->id, $user, false);

        $message->load(['user.formateur', 'user.apprenant', 'user.roles']);

        return $this->serializeMessage($message, $user);
    }

    /**
     * Modifie un message (réservé strictement à son auteur, garantit le flag `is_edited`).
     *
     * @return array<string, mixed>
     * @throws AuthorizationException
     */
    public function updateMessage(
        Discussion $discussion,
        DiscussionMessage $message,
        User $user,
        string $contenu
    ): array {
        app(DiscussionService::class)->assertCanAccessDiscussion($discussion, $user);

        if ((int) $message->discussion_id !== (int) $discussion->id) {
            abort(404);
        }

        if ((int) $message->user_id !== (int) $user->id) {
            throw new AuthorizationException(__('Seul l’auteur du message peut le modifier.'));
        }

        $message->contenu = trim($contenu);
        $message->updated_at = $this->nextEditedTimestamp($message->created_at);
        $message->save();

        $message->load(['user.formateur', 'user.apprenant', 'user.roles']);

        return $this->serializeMessage($message, $user);
    }

    /**
     * Supprime un message (réservé strictement à son auteur).
     *
     * @throws AuthorizationException
     */
    public function deleteMessage(Discussion $discussion, DiscussionMessage $message, User $user): void
    {
        app(DiscussionService::class)->assertCanAccessDiscussion($discussion, $user);

        if ((int) $message->discussion_id !== (int) $discussion->id) {
            abort(404);
        }

        if ((int) $message->user_id !== (int) $user->id) {
            throw new AuthorizationException(__('Seul l’auteur du message peut le supprimer.'));
        }

        $message->delete();
    }

    /**
     * Formate un message selon le contrat unifié `<x-ui.chat-thread>`.
     *
     * @return array<string, mixed>
     */
    public function serializeMessage(DiscussionMessage $message, User $currentUser): array
    {
        $author = $message->user;
        $roleMeta = $this->resolveChatRoleMeta($author);
        $dateParts = $this->formatChatDateParts($message->created_at);
        $isMine = (int) $message->user_id === (int) $currentUser->id;

        return [
            'id' => (int) $message->id,
            'contenu' => (string) $message->contenu,
            'commentaire' => (string) $message->contenu,
            'sender_role' => $roleMeta['role'],
            'sender_role_label' => $roleMeta['label'],
            'sender_name' => $this->resolveChatDisplayName($author),
            'date_label' => $dateParts['date_label'],
            'time_label' => $dateParts['time_label'],
            'is_mine' => $isMine,
            'is_edited' => $this->isChatMessageEdited($message->created_at, $message->updated_at),
            'can_edit' => $isMine,
            'can_delete' => $isMine,
            'can_pin_feedback' => false,
            'is_pinned_feedback' => false,
        ];
    }
}
