<?php
namespace Modules\PkgSessions\Models;
use Modules\PkgSessions\Models\Base\BaseChapitreValidation;

class ChapitreValidation extends BaseChapitreValidation
{
    protected $casts = [
        'validated_at' => 'datetime',
    ];
}
