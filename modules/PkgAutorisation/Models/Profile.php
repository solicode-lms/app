<?php

namespace Modules\PkgAutorisation\Models;

use Modules\PkgAutorisation\Models\Base\BaseProfile;

class Profile extends BaseProfile
{
    public function __toString(): string
    {
        return (string) ($this->user?->email ?? $this->id ?? '');
    }

    public function generateReference(): string
    {
        return (string) ($this->user?->reference ?? $this->user?->email ?? $this->id ?? '');
    }
}
