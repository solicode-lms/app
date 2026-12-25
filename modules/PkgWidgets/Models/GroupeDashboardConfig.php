<?php

namespace Modules\PkgWidgets\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Models\Projet;

class GroupeDashboardConfig extends Model
{
    protected $table = 'groupe_dashboard_configs';

    protected $fillable = [
        'groupe_id',
        'projet_actif_id',
        'updated_by_user_id',
    ];

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class, 'groupe_id');
    }

    public function projetActif(): BelongsTo
    {
        return $this->belongsTo(Projet::class, 'projet_actif_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
