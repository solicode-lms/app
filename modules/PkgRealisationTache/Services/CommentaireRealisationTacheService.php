<?php

namespace Modules\PkgRealisationTache\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Core\Services\UserPackageParametreService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationTache\Models\CommentaireRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\Base\BaseCommentaireRealisationTacheService;

/**
 * Service métier pour les échanges (chat) liés à une RealisationTache.
 */
class CommentaireRealisationTacheService extends BaseCommentaireRealisationTacheService
{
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
            Role::ADMIN_ROLE,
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
            'REVISION_NECESSAIRE',
            'APPROVED',
            'NOT_VALIDATED',
            'VALIDE_INTERMEDIAIRE',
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
            'workflow_code' => 'REVISION_NECESSAIRE',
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

        if ($user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::ADMIN_ROLE, 'root'])) {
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

        if (!$user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::ADMIN_ROLE, 'root'])) {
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

        $rtId = (int) $realisationTache->id;
        $userId = (int) $user->id;
        $indexKey = $this->typingIndexCacheKey($rtId);
        $userKey = $this->typingUserCacheKey($rtId, $userId);

        $indexedIds = Cache::get($indexKey, []);
        $indexedIds = is_array($indexedIds)
            ? array_values(array_unique(array_map('intval', $indexedIds)))
            : [];

        if ($typing) {
            Cache::put($userKey, [
                'id' => $userId,
                'name' => $this->resolveTypingDisplayName($user),
            ], now()->addSeconds(4));

            if (!in_array($userId, $indexedIds, true)) {
                $indexedIds[] = $userId;
            }
            Cache::put($indexKey, $indexedIds, now()->addMinutes(5));

            return;
        }

        Cache::forget($userKey);
        $remaining = array_values(array_filter($indexedIds, static fn (int $id) => $id !== $userId));
        if (empty($remaining)) {
            Cache::forget($indexKey);
        } else {
            Cache::put($indexKey, $remaining, now()->addMinutes(5));
        }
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

        $rtId = (int) $realisationTache->id;
        $indexKey = $this->typingIndexCacheKey($rtId);
        $indexedIds = Cache::get($indexKey, []);
        if (!is_array($indexedIds) || empty($indexedIds)) {
            return [];
        }

        $stillActiveIds = [];
        $activeUsers = [];

        foreach (array_unique(array_map('intval', $indexedIds)) as $uid) {
            $entry = Cache::get($this->typingUserCacheKey($rtId, $uid));
            if (!is_array($entry) || empty($entry['name'])) {
                continue;
            }

            $stillActiveIds[] = $uid;
            if ($uid !== (int) $currentUser->id) {
                $activeUsers[] = [
                    'id' => (int) ($entry['id'] ?? $uid),
                    'name' => (string) $entry['name'],
                ];
            }
        }

        if (count($stillActiveIds) !== count($indexedIds)) {
            if (empty($stillActiveIds)) {
                Cache::forget($indexKey);
            } else {
                Cache::put($indexKey, $stillActiveIds, now()->addMinutes(5));
            }
        }

        return $activeUsers;
    }

    protected function typingIndexCacheKey(int $realisationTacheId): string
    {
        return "realisation_tache_chat_typing_index_{$realisationTacheId}";
    }

    protected function typingUserCacheKey(int $realisationTacheId, int $userId): string
    {
        return "realisation_tache_chat_typing_{$realisationTacheId}_{$userId}";
    }

    protected function resolveTypingDisplayName(User $user): string
    {
        if ($user->apprenant) {
            $fullName = trim(($user->apprenant->nom ?? '') . ' ' . ($user->apprenant->prenom ?? ''));
            if ($fullName !== '') {
                return $fullName;
            }
        }

        if ($user->formateur) {
            $fullName = trim(($user->formateur->nom ?? '') . ' ' . ($user->formateur->prenom ?? ''));
            if ($fullName !== '') {
                return $fullName;
            }
        }

        $userName = trim((string) ($user->name ?? ''));

        return $userName !== '' ? $userName : __('Utilisateur');
    }

    /**
     * Crée un message dans le fil de discussion de la tâche.
     *
     * @return array<string, mixed>
     */
    public function createMessageForRealisationTache(RealisationTache $realisationTache, User $user, string $commentaire): array
    {
        $this->assertCanAccessChat($realisationTache, $user);

        $isFormateurSide = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::ADMIN_ROLE, 'root']);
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
        $now = now()->startOfSecond();
        $message->updated_at = ($message->created_at && $now->lte($message->created_at->copy()->startOfSecond()))
            ? $message->created_at->copy()->startOfSecond()->addSecond()
            : $now;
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

        return $user->hasAnyRole([Role::ADMIN_ROLE, 'root'])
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

        $refDate = $message->dateCommentaire
            ? Carbon::parse($message->dateCommentaire)
            : ($message->created_at ?? now());

        $dateLabel = match (true) {
            $refDate->isToday() => __('Aujourd’hui'),
            $refDate->isYesterday() => __('Hier'),
            default => $refDate->format('d/m/Y'),
        };

        $isMine = $this->isMessageAuthor($message, $user);
        $isEdited = $message->created_at && $message->updated_at
            ? $message->updated_at->gt($message->created_at)
            : false;
        $isFormateurActor = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::ADMIN_ROLE, 'root']);
        $isPinnedFeedback = $pinnedFeedbackText !== null
            && $pinnedFeedbackText !== ''
            && $pinnedFeedbackText === trim((string) $message->commentaire);

        return [
            'id' => (int) $message->id,
            'commentaire' => (string) $message->commentaire,
            'sender_role' => $senderRole,
            'sender_name' => $senderName,
            'date_label' => $dateLabel,
            'time_label' => $refDate->format('H:i'),
            'is_mine' => $isMine,
            'is_edited' => $isEdited,
            'can_edit' => $isMine,
            'can_delete' => $isMine,
            'can_pin_feedback' => $isFormateurActor,
            'is_pinned_feedback' => $isPinnedFeedback,
        ];
    }
}
