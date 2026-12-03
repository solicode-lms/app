<?php

namespace Modules\PkgAbsences\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Modules\Core\Models\BaseModel;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;

/**
 * Trace technique des tâches passées à ABSENT lors d'une absence enregistrée,
 * afin de restaurer exactement leur état d'origine en cas de correction vers Présent.
 */
class PresenceTacheAbsence extends BaseModel
{
    protected $table = 'presence_tache_absences';

    protected $fillable = [
        'reference',
        'presence_id',
        'realisation_tache_id',
        'ancien_etat_realisation_tache_id',
    ];

    public function generateReference(): string
    {
        if (!empty($this->presence_id) && !empty($this->realisation_tache_id)) {
            return sprintf('PTA-P%s-RT%s', $this->presence_id, $this->realisation_tache_id);
        }

        return 'PTA-' . Str::uuid();
    }

    public function presence(): BelongsTo
    {
        return $this->belongsTo(Presence::class, 'presence_id', 'id');
    }

    public function realisationTache(): BelongsTo
    {
        return $this->belongsTo(RealisationTache::class, 'realisation_tache_id', 'id');
    }

    public function ancienEtatRealisationTache(): BelongsTo
    {
        return $this->belongsTo(EtatRealisationTache::class, 'ancien_etat_realisation_tache_id', 'id');
    }
}
