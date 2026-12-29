<?php

namespace Modules\PkgNotification\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Core\Services\UserPackageParametreService;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Services\Base\BaseNotificationService;
use Modules\PkgWidgets\Services\GroupeDashboardConfigService;

/**
 * Service métier Notification — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class NotificationService extends BaseNotificationService
{
    public const PARAM_PACKAGE = 'PkgNotification';
    public const PARAM_SOUND_MODE = 'sound_mode';
    public const SOUND_MODE_ALL = 'all';
    public const SOUND_MODE_PRIORITY_ONLY = 'priority_only';
    public const SOUND_MODE_MUTED = 'muted';
    public const VALID_SOUND_MODES = [
        self::SOUND_MODE_ALL,
        self::SOUND_MODE_PRIORITY_ONLY,
        self::SOUND_MODE_MUTED,
    ];
    public const PRIORITY_NORMAL = 'normal';
    public const PRIORITY_HIGH = 'high';
    /**
     * Ne pas rechercher sur la colonne JSON `data`.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'user_id',
        'title',
        'message',
        'is_read',
        'type',
        'sent_at',
    ];

    /**
     * Calculs dynamiques sur l'entité Notification.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function dataCalcul(array $data): array
    {
        $notification = parent::dataCalcul($data);
        if (array_key_exists('is_read', $notification)) {
            $notification['is_read'] = (bool) $notification['is_read'];
        }

        return $notification;
    }

    /**
     * Expose le lien d'action éventuel (`data_lien`), la date relative (`sent_at_human`)
     * et les indicateurs de priorité sonore.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);
        $rawData = is_array($item->data) ? $item->data : [];
        $sentAt = $item->sent_at ? Carbon::parse($item->sent_at) : null;
        $priority = (string) ($item->priority ?? self::PRIORITY_NORMAL);
        $isSoundAlert = (bool) ($item->is_sound_alert ?? false);

        $data['data_lien'] = !empty($rawData['lien']) && is_string($rawData['lien']) ? $rawData['lien'] : null;
        $data['sent_at_human'] = $sentAt ? $sentAt->diffForHumans() : null;
        $data['priority'] = $priority !== '' ? $priority : self::PRIORITY_NORMAL;
        $data['is_sound_alert'] = $isSoundAlert;
        $data['is_priority'] = $isSoundAlert || $data['priority'] === self::PRIORITY_HIGH;

        return $data;
    }

    /**
     * Indique si les colonnes de priorité sonore sont déjà migrées sur `notifications`.
     */
    protected function hasSoundColumns(): bool
    {
        try {
            return Schema::hasColumn('notifications', 'priority')
                && Schema::hasColumn('notifications', 'is_sound_alert');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Envoie une notification à un utilisateur.
     */
    public function sendNotification(
        int $userId,
        string $title,
        string $message,
        array $data = [],
        ?string $type = null,
        string $priority = self::PRIORITY_NORMAL,
        ?bool $isSoundAlert = null
    ) {
        $normalizedPriority = $priority === self::PRIORITY_HIGH ? self::PRIORITY_HIGH : self::PRIORITY_NORMAL;
        if ($isSoundAlert === null) {
            $isSoundAlert = $normalizedPriority === self::PRIORITY_HIGH
                || in_array($type, [NotificationType::FEEDBACK_FORMATEUR->value, NotificationType::TACHE_REJETEE->value], true);
        }

        $payload = [
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'data' => empty($data) ? null : $data,
            'sent_at' => now(),
        ];

        $hasSoundColumns = $this->hasSoundColumns();
        if ($hasSoundColumns) {
            $payload['priority'] = $normalizedPriority;
            $payload['is_sound_alert'] = (bool) $isSoundAlert;
        }

        $notification = $this->create($payload);

        if ($hasSoundColumns && $notification) {
            $needsPrioritySync = ($notification->priority ?? null) !== $normalizedPriority
                || (bool) ($notification->is_sound_alert ?? false) !== (bool) $isSoundAlert;
            if ($needsPrioritySync) {
                $notification->forceFill([
                    'priority' => $normalizedPriority,
                    'is_sound_alert' => (bool) $isSoundAlert,
                ])->saveQuietly();
            }
        }

        return $notification;
    }

    /**
     * Envoie une notification liée à un modèle pour ouvrir directement la fiche concernée.
     */
    public function sendNotificationToReadData(
        string $modelName,
        int|string $modelId,
        int $userId,
        ?string $title = null,
        ?string $message = null,
        ?string $type = null,
        string $priority = self::PRIORITY_NORMAL,
        ?bool $isSoundAlert = null
    ) {
        if (empty($title)) {
            $title = 'Notification liée à ' . Str::headline($modelName);
        }

        if (empty($message)) {
            $message = 'Une action a été réalisée sur ' . Str::lower(Str::headline($modelName)) . '.';
        }

        $routeName = Str::camel(Str::plural($modelName)) . '.index';
        $contextKey = Str::camel($modelName) . '.index';

        $data = [
            'lien' => route($routeName, [
                'contextKey' => $contextKey,
                'action' => 'edit',
                'id' => $modelId,
            ]),
            Str::camel($modelName) => $modelId,
        ];

        return $this->sendNotification(
            $userId,
            $title,
            $message,
            $data,
            $type,
            $priority,
            $isSoundAlert
        );
    }

    /**
     * Marque une notification comme lue.
     */
    public function markAsRead(int $notificationId): void
    {
        $notification = $this->find($notificationId);
        if ($notification && !$notification->is_read) {
            $notification->update(['is_read' => true]);
        }
    }

    /**
     * Marque toutes les notifications non lues d'un utilisateur comme lues.
     */
    public function markAllAsReadForUser(int $userId): void
    {
        $this->newQuery()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    /**
     * Récupère les notifications non lues pour un utilisateur.
     */
    public function getUnreadNotifications(int $userId, int $limit = 10)
    {
        return $this->newQuery()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Compte les notifications non lues pour un utilisateur.
     */
    public function countUnreadNotifications(int $userId): int
    {
        return $this->newQuery()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    /**
     * Retourne le mode sonore personnel choisi par l'utilisateur (`all`, `priority_only`, `muted`).
     */
    public function getUserSoundMode(User $user): string
    {
        try {
            $mode = app(UserPackageParametreService::class)->getParametre(
                (int) $user->id,
                self::PARAM_PACKAGE,
                self::PARAM_SOUND_MODE,
                self::SOUND_MODE_ALL
            );

            return in_array($mode, self::VALID_SOUND_MODES, true) ? (string) $mode : self::SOUND_MODE_ALL;
        } catch (\Throwable) {
            return self::SOUND_MODE_ALL;
        }
    }

    /**
     * Enregistre le mode sonore personnel d'un utilisateur dans `user_package_parametres`.
     */
    public function setUserSoundMode(User $user, string $mode): string
    {
        $safeMode = in_array($mode, self::VALID_SOUND_MODES, true) ? $mode : self::SOUND_MODE_ALL;

        app(UserPackageParametreService::class)->setParametres(
            (int) $user->id,
            self::PARAM_PACKAGE,
            [self::PARAM_SOUND_MODE => $safeMode]
        );

        return $safeMode;
    }

    /**
     * Résout l'état sonore effectif de l'utilisateur en combinant sa préférence personnelle
     * et l'éventuel mute collectif activé par le formateur sur son groupe.
     *
     * @return array<string, mixed>
     */
    public function resolveSoundStateForUser(User $user): array
    {
        $userMode = $this->getUserSoundMode($user);
        $trainerState = app(GroupeDashboardConfigService::class)->resolveNotificationSoundStateForApprenant($user);
        $mutedByTrainer = (bool) ($trainerState['muted_by_trainer'] ?? false);
        $effectiveMode = $mutedByTrainer ? self::SOUND_MODE_MUTED : $userMode;

        return [
            'user_mode' => $userMode,
            'effective_mode' => $effectiveMode,
            'user_muted' => $userMode === self::SOUND_MODE_MUTED,
            'muted_by_trainer' => $mutedByTrainer,
            'effective_muted' => $effectiveMode === self::SOUND_MODE_MUTED,
            'trainer_name' => $trainerState['trainer_name'] ?? null,
            'groupe_label' => $trainerState['groupe_label'] ?? null,
            'muted_at_human' => $trainerState['muted_at_human'] ?? null,
        ];
    }

    /**
     * Retourne les données du flux de notifications pour la barre supérieure ActiveUI.
     *
     * @return array<string, mixed>
     */
    public function getTopbarFeedForUser(User $user, int $limit = 8): array
    {
        $userId = (int) $user->id;
        $unreadCount = $this->countUnreadNotifications($userId);
        $latestUnreadId = (int) ($this->newQuery()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->max('id') ?? 0);

        $rows = $this->newQuery()
            ->where('user_id', $userId)
            ->orderBy('is_read')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $items = $rows->map(function ($item): array {
            $serialized = $this->serializeItem($item);
            $typeEnum = is_string($item->type) ? NotificationType::tryFrom($item->type) : null;
            $plainMessage = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($item->message ?? ''))) ?? '');

            return [
                'id' => (int) $item->id,
                'title' => (string) ($item->title ?? ''),
                'message_excerpt' => Str::limit($plainMessage, 110),
                'type' => $item->type ? (string) $item->type : null,
                'type_label' => $typeEnum?->label(),
                'priority' => $serialized['priority'],
                'is_sound_alert' => (bool) $serialized['is_sound_alert'],
                'is_priority' => (bool) $serialized['is_priority'],
                'is_read' => (bool) $item->is_read,
                'data_lien' => $serialized['data_lien'],
                'sent_at_human' => $serialized['sent_at_human']
                    ?? ($item->created_at ? $item->created_at->diffForHumans() : null),
            ];
        })->values()->all();

        return [
            'items' => $items,
            'unread_count' => $unreadCount,
            'latest_unread_id' => $latestUnreadId,
            'sound_state' => $this->resolveSoundStateForUser($user),
        ];
    }
}
