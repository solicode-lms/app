<?php

namespace Modules\PkgWidgets\Models;

use Modules\PkgWidgets\Models\Base\BaseSnapshotIndicateurRecherche;

class SnapshotIndicateurRecherche extends BaseSnapshotIndicateurRecherche
{
    /**
     * @var array<string, string>
     */
    protected $casts = [
        'date_capture' => 'datetime',
        'donnees_detail_json' => 'array',
        'taille_echantillon' => 'integer',
    ];
}
