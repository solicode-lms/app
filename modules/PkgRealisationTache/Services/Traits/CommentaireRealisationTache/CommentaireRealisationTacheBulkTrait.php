<?php

namespace Modules\PkgRealisationTache\Services\Traits\CommentaireRealisationTache;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationTache\Models\CommentaireRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;

/**
 * Trait dédié à l'envoi, la lecture, la modification et la suppression de messages en masse (`bulk`)
 * par un formateur vers les apprenants des réalisations de tâches cochées.
 */
trait CommentaireRealisationTacheBulkTrait
{
    /**
     * Détermine si l'utilisateur courant est un formateur autorisé à envoyer
     * un message en masse à ses apprenants.
     */
    public function canSendBulkMessage(?User $user, bool $checkActiveUiRole = false): bool
    {
        if (!$user || $user->formateur === null) {
            return false;
        }

        if (!$user->can('edit-realisationTache')) {
            return false;
        }

        $trainerRoles = [Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE];

        if ($checkActiveUiRole) {
            return app(ActiveRoleService::class)->hasActiveUiRole($user, $trainerRoles);
        }

        return $user->hasAnyRole($trainerRoles);
    }

    /**
     * Vérifie la garde de mot de passe et le statut formateur autorisé.
     *
     * @throws AuthorizationException
     */
    protected function assertCanManageBulkMessages(User $user): int
    {
        if (!session()->has('impersonated_by_id') && $user->must_change_password) {
            throw new AuthorizationException(__('Vous devez changer votre mot de passe avant d’accéder à l’application.'));
        }

        if (!$this->canSendBulkMessage($user)) {
            throw new AuthorizationException(__('Seul un formateur peut gérer des messages en masse pour ses apprenants.'));
        }

        return (int) $user->formateur->id;
    }

    /**
     * Charge et valide les tâches cochées appartenant strictement au formateur.
     *
     * @param  array<int, int|string>  $realisationTacheIds
     * @return \Illuminate\Database\Eloquent\Collection<int, RealisationTache>
     *
     * @throws AuthorizationException
     */
    protected function resolveOwnedBulkTasks(array $realisationTacheIds, int $formateurId)
    {
        $normalizedIds = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $realisationTacheIds),
            static fn (int $id): bool => $id > 0
        )));

        if (empty($normalizedIds)) {
            return collect();
        }

        $tasks = RealisationTache::query()
            ->whereIn('id', $normalizedIds)
            ->with([
                'tache:id,titre',
                'etatRealisationTache.workflowTache',
                'realisationProjet.apprenant:id,nom,prenom,user_id',
                'realisationProjet.affectationProjet.projet:id,formateur_id',
            ])
            ->get();

        if ($tasks->isEmpty()) {
            throw new AuthorizationException(__('Aucune réalisation de tâche accessible dans votre sélection.'));
        }

        $hasForeignTask = $tasks->contains(
            static fn (RealisationTache $rt): bool => (int) ($rt->realisationProjet?->affectationProjet?->projet?->formateur_id ?? 0) !== $formateurId
        );

        if ($hasForeignTask || $tasks->count() !== count($normalizedIds)) {
            throw new AuthorizationException(__('Vous ne pouvez envoyer un message en masse qu’aux apprenants de vos propres projets.'));
        }

        return $tasks;
    }

    /**
     * Charge et vérifie que tous les messages ciblés appartiennent bien au formateur et à ses projets.
     *
     * @param  array<int, int|string>  $messageIds
     * @return \Illuminate\Database\Eloquent\Collection<int, CommentaireRealisationTache>
     *
     * @throws AuthorizationException
     */
    protected function resolveOwnedBulkMessages(array $messageIds, User $user, int $formateurId)
    {
        $normalizedIds = array_values(array_unique(array_filter(
            array_map(static fn ($id): int => (int) $id, $messageIds),
            static fn (int $id): bool => $id > 0
        )));

        if (empty($normalizedIds)) {
            throw new AuthorizationException(__('Aucun message sélectionné.'));
        }

        $messages = CommentaireRealisationTache::query()
            ->whereIn('id', $normalizedIds)
            ->with([
                'realisationTache.tache:id,titre',
                'realisationTache.realisationProjet.apprenant:id,user_id',
                'realisationTache.realisationProjet.affectationProjet.projet:id,formateur_id',
            ])
            ->get();

        if ($messages->count() !== count($normalizedIds)) {
            throw new AuthorizationException(__('Certains messages sélectionnés sont introuvables ou inaccessibles.'));
        }

        foreach ($messages as $msg) {
            $projetFormateurId = (int) ($msg->realisationTache?->realisationProjet?->affectationProjet?->projet?->formateur_id ?? 0);
            if (!$msg->realisationTache || !$this->isMessageAuthor($msg, $user) || $projetFormateurId !== $formateurId) {
                throw new AuthorizationException(__('Seul le formateur auteur peut modifier ou supprimer ces messages en masse.'));
            }
        }

        return $messages;
    }

    /**
     * Retourne les messages envoyés en masse par le formateur communs aux tâches cochées (groupés par contenu + horodatage).
     *
     * @param  array<int, int|string>  $realisationTacheIds
     * @return array<int, array<string, mixed>>
     *
     * @throws AuthorizationException
     */
    public function getBulkMessagesForRealisationTaches(array $realisationTacheIds, User $user): array
    {
        $formateurId = $this->assertCanManageBulkMessages($user);
        $tasks = $this->resolveOwnedBulkTasks($realisationTacheIds, $formateurId);
        if ($tasks->isEmpty()) {
            return [];
        }

        $taskIds = $tasks->pluck('id')->all();
        $apprenantByTaskId = $tasks->mapWithKeys(static fn (RealisationTache $rt): array => [
            (int) $rt->id => $rt->realisationProjet?->apprenant_id ? (int) $rt->realisationProjet->apprenant_id : null,
        ])->all();

        $rawMessages = CommentaireRealisationTache::query()
            ->setEagerLoads([])
            ->whereIn('realisation_tache_id', $taskIds)
            ->where('formateur_id', $formateurId)
            ->whereNull('apprenant_id')
            ->orderByRaw('COALESCE(dateCommentaire, created_at) asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'commentaire', 'dateCommentaire', 'realisation_tache_id', 'created_at', 'updated_at']);

        $minGroupSize = count($taskIds) > 1 ? 2 : 1;
        $groups = [];

        foreach ($rawMessages as $msg) {
            $ts = $msg->dateCommentaire ?? $msg->created_at;
            $bucket = $ts ? Carbon::parse($ts)->format('Y-m-d H:i') : 'none';
            $text = trim((string) $msg->commentaire);
            $key = sha1($text . '|' . $bucket);

            if (!isset($groups[$key])) {
                $dateParts = $this->formatChatDateParts($ts);
                $groups[$key] = [
                    'message_ids' => [],
                    'task_ids' => [],
                    'recipient_ids' => [],
                    'commentaire' => $text,
                    'date_label' => $dateParts['date_label'],
                    'time_label' => $dateParts['time_label'],
                    'is_edited' => false,
                ];
            }

            $rtId = (int) $msg->realisation_tache_id;
            $groups[$key]['message_ids'][] = (int) $msg->id;
            $groups[$key]['task_ids'][$rtId] = true;
            if (!empty($apprenantByTaskId[$rtId])) {
                $groups[$key]['recipient_ids'][$apprenantByTaskId[$rtId]] = true;
            }
            if ($this->isChatMessageEdited($msg->created_at, $msg->updated_at)) {
                $groups[$key]['is_edited'] = true;
            }
        }

        $result = [];
        foreach ($groups as $group) {
            $tasksCount = count($group['task_ids']);
            if ($tasksCount < $minGroupSize) {
                continue;
            }

            $result[] = [
                'message_ids' => array_values(array_unique($group['message_ids'])),
                'commentaire' => $group['commentaire'],
                'sent_tasks_count' => $tasksCount,
                'recipients_count' => count($group['recipient_ids']),
                'date_label' => $group['date_label'],
                'time_label' => $group['time_label'],
                'is_edited' => $group['is_edited'],
            ];
        }

        return $result;
    }

    /**
     * Envoie un même message à toutes les réalisations de tâches cochées appartenant au formateur.
     *
     * @param  array<int, int|string>  $realisationTacheIds
     * @return array{
     *     message_ids: array<int, int>,
     *     sent_tasks_count: int,
     *     recipients_count: int,
     *     revision_applied_count: int,
     *     message_preview: array<string, mixed>|null
     * }
     *
     * @throws AuthorizationException
     */
    public function createBulkMessagesForRealisationTaches(
        array $realisationTacheIds,
        User $user,
        string $commentaire,
        bool $setRevisionNecessaire = false
    ): array {
        $formateurId = $this->assertCanManageBulkMessages($user);
        $tasks = $this->resolveOwnedBulkTasks($realisationTacheIds, $formateurId);

        if ($tasks->isEmpty()) {
            return [
                'message_ids' => [],
                'sent_tasks_count' => 0,
                'recipients_count' => 0,
                'revision_applied_count' => 0,
                'message_preview' => null,
            ];
        }

        $createdMessageIds = [];
        $sentCount = 0;
        $revisionAppliedCount = 0;
        $recipientIds = [];
        $lastSerialized = null;

        DB::transaction(function () use (
            $tasks,
            $user,
            $commentaire,
            $setRevisionNecessaire,
            &$createdMessageIds,
            &$sentCount,
            &$revisionAppliedCount,
            &$recipientIds,
            &$lastSerialized
        ): void {
            foreach ($tasks as $rt) {
                $serialized = $this->createMessageForRealisationTache($rt, $user, $commentaire);
                if (!empty($serialized['id'])) {
                    $createdMessageIds[] = (int) $serialized['id'];
                }
                $lastSerialized = $serialized;
                $sentCount++;

                $apprenantId = $rt->realisationProjet?->apprenant_id;
                if ($apprenantId) {
                    $recipientIds[(int) $apprenantId] = true;
                }

                if ($setRevisionNecessaire) {
                    $revResult = $this->applyRevisionFromChat($rt, $user);
                    if (!empty($revResult['changed'])) {
                        $revisionAppliedCount++;
                    }
                }
            }
        });

        return [
            'message_ids' => $createdMessageIds,
            'sent_tasks_count' => $sentCount,
            'recipients_count' => count($recipientIds),
            'revision_applied_count' => $revisionAppliedCount,
            'message_preview' => $lastSerialized,
        ];
    }

    /**
     * Modifie en masse un lot de messages créés par le formateur.
     *
     * @param  array<int, int|string>  $messageIds
     * @return array{updated_count: int, commentaire: string, is_edited: bool, time_label: string}
     *
     * @throws AuthorizationException
     */
    public function updateBulkMessagesForFormateur(array $messageIds, User $user, string $commentaire): array
    {
        $formateurId = $this->assertCanManageBulkMessages($user);
        $messages = $this->resolveOwnedBulkMessages($messageIds, $user, $formateurId);
        $trimmed = trim($commentaire);
        $updatedCount = 0;
        $lastTimeLabel = '';

        DB::transaction(function () use ($messages, $user, $trimmed, &$updatedCount, &$lastTimeLabel): void {
            foreach ($messages as $msg) {
                $serialized = $this->updateMessageForRealisationTache($msg->realisationTache, $msg, $user, $trimmed);
                $lastTimeLabel = (string) ($serialized['time_label'] ?? '');
                $updatedCount++;
            }
        });

        return [
            'updated_count' => $updatedCount,
            'commentaire' => $trimmed,
            'is_edited' => true,
            'time_label' => $lastTimeLabel,
        ];
    }

    /**
     * Supprime en masse un lot de messages créés par le formateur.
     *
     * @param  array<int, int|string>  $messageIds
     * @return array{deleted_count: int}
     *
     * @throws AuthorizationException
     */
    public function deleteBulkMessagesForFormateur(array $messageIds, User $user): array
    {
        $formateurId = $this->assertCanManageBulkMessages($user);
        $messages = $this->resolveOwnedBulkMessages($messageIds, $user, $formateurId);
        $deletedCount = 0;

        DB::transaction(function () use ($messages, $user, &$deletedCount): void {
            foreach ($messages as $msg) {
                $this->deleteMessageForRealisationTache($msg->realisationTache, $msg, $user);
                $deletedCount++;
            }
        });

        return [
            'deleted_count' => $deletedCount,
        ];
    }
}
