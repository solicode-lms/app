<?php

namespace Modules\PkgNotification\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Modules\PkgNotification\Services\Base\BaseNotificationService;

/**
 * Service métier Notification — architecture V3 stateless (`Base3Service`).
 *
 * @gapp-version V3
 */
class NotificationService extends BaseNotificationService
{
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
     * Expose le lien d'action éventuel (`data_lien`) et la date relative (`sent_at_human`).
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);
        $rawData = is_array($item->data) ? $item->data : [];
        $sentAt = $item->sent_at ? Carbon::parse($item->sent_at) : null;

        $data['data_lien'] = !empty($rawData['lien']) && is_string($rawData['lien']) ? $rawData['lien'] : null;
        $data['sent_at_human'] = $sentAt ? $sentAt->diffForHumans() : null;

        return $data;
    }

    /**
     * Envoie une notification à un utilisateur.
     */
    public function sendNotification(int $userId, string $title, string $message, array $data = [], ?string $type = null)
    {
        return $this->create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'data' => empty($data) ? null : $data,
            'sent_at' => now(),
        ]);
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
        ?string $type = null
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
            $type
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
}
