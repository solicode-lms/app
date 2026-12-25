<?php

namespace Modules\PkgAbsences\Models;

use Illuminate\Support\Str;
use Modules\PkgAbsences\Models\Base\BasePresenceTacheAbsence;

class PresenceTacheAbsence extends BasePresenceTacheAbsence
{
    public function generateReference(): string
    {
        if (!empty($this->presence_id) && !empty($this->realisation_tache_id)) {
            return sprintf('PTA-P%s-RT%s', $this->presence_id, $this->realisation_tache_id);
        }

        return 'PTA-' . Str::uuid();
    }
}

