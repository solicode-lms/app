<?php

namespace Modules\PkgNotification\Models;

use Modules\PkgNotification\Models\Base\BaseNotification;
use Modules\PkgNotification\Services\NotificationService;

class Notification extends BaseNotification
{
    protected $casts = [
        'data' => 'array',
        'sent_at' => 'datetime',
        'is_read' => 'boolean',
        'is_sound_alert' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(static function (self $notification): void {
            NotificationService::bumpUserFeedVersion((int) $notification->user_id);
        });

        static::deleted(static function (self $notification): void {
            NotificationService::bumpUserFeedVersion((int) $notification->user_id);
        });
    }
}
