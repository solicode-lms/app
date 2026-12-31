<?php

namespace Modules\PkgRealisationTache\Models;

use Modules\PkgRealisationTache\Models\Base\BaseLiveCoding;
use Modules\PkgRealisationTache\Services\LiveCodingService;

class LiveCoding extends BaseLiveCoding
{
    public array $statInvalidationDomains = [
        ['domain' => 'live_coding', 'groupe_path' => 'realisationTache.realisationProjet.affectationProjet.groupe_id'],
        ['domain' => 'centre', 'groupe_path' => null],
    ];

    protected $casts = [
        'est_valide' => 'boolean',
        'tentative' => 'integer',
        'date_passage' => 'datetime',
    ];

    protected static function booted(): void
    {
        parent::booted();

        static::saved(function (LiveCoding $lc) {
            if ($lc->realisationTache) {
                app(LiveCodingService::class)->synchroniserCacheGatingDepuisLiveCodings($lc->realisationTache);
            }
        });

        static::deleted(function (LiveCoding $lc) {
            if ($lc->realisationTache) {
                app(LiveCodingService::class)->synchroniserCacheGatingDepuisLiveCodings($lc->realisationTache);
            }
        });
    }
}

