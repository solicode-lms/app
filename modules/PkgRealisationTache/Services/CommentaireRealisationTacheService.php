<?php

namespace Modules\PkgRealisationTache\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Models\CommentaireRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\Base\BaseCommentaireRealisationTacheService;

/**
 * Service métier pour les échanges (chat) liés à une RealisationTache.
 */
class CommentaireRealisationTacheService extends BaseCommentaireRealisationTacheService
{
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

        return CommentaireRealisationTache::query()
            ->with(['formateur', 'apprenant'])
            ->where('realisation_tache_id', $realisationTache->id)
            ->orderByRaw('COALESCE(dateCommentaire, created_at) asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(fn (CommentaireRealisationTache $msg) => $this->serializeChatMessage($msg, $user))
            ->values()
            ->all();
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

        return $this->serializeChatMessage($message, $user);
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

        return $this->serializeChatMessage($message, $user);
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
    protected function serializeChatMessage(CommentaireRealisationTache $message, User $user): array
    {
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
        ];
    }
}
