<?php

namespace Modules\PkgNotification\Models;

use Illuminate\Support\Str;
use Modules\PkgNotification\Models\Base\BaseDiscussionMessage;

class DiscussionMessage extends BaseDiscussionMessage
{
    public array $statInvalidationDomains = [
        ['domain' => 'discussions', 'groupe_path' => null],
        ['domain' => 'sessions', 'groupe_path' => null],
    ];

    public function generateReference(): string
    {
        return 'DMSG-' . Str::upper(Str::random(10));
    }

    public function __toString()
    {
        return Str::limit((string) ($this->contenu ?? ''), 60);
    }
}
