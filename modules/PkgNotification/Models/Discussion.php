<?php

namespace Modules\PkgNotification\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;
use Modules\PkgNotification\Models\Base\BaseDiscussion;

class Discussion extends BaseDiscussion
{
    public array $statInvalidationDomains = [
        ['domain' => 'discussions', 'groupe_path' => null],
        ['domain' => 'sessions', 'groupe_path' => null],
    ];

    protected $casts = [
        'reunion_demandee_at' => 'datetime',
    ];

    public function generateReference(): string
    {
        return 'DISC-' . Str::upper(Str::random(10));
    }

    public function discussable(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'discussable_type', 'discussable_id');
    }

    public function context(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'context_type', 'context_id');
    }

    public function messages(): HasMany
    {
        return $this->discussionMessages();
    }
}
