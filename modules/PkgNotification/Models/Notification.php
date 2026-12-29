<?php

namespace Modules\PkgNotification\Models;

use Modules\PkgNotification\Models\Base\BaseNotification;

class Notification extends BaseNotification
{
    protected $casts = [
        'data' => 'array',
        'sent_at' => 'datetime',
        'is_read' => 'boolean',
        'is_sound_alert' => 'boolean',
    ];
}
