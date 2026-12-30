<?php
namespace Modules\PkgSessions\Models;
use Modules\PkgSessions\Models\Base\BaseSessionValidation;

class SessionValidation extends BaseSessionValidation
{
    protected $casts = [
        'validated_at' => 'datetime',
    ];
}
