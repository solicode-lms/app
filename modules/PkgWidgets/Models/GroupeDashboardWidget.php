<?php

namespace Modules\PkgWidgets\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\PkgApprenants\Models\Groupe;
use Modules\PkgAutorisation\Models\User;

class GroupeDashboardWidget extends Model
{
    protected $table = 'groupe_dashboard_widgets';

    protected $fillable = [
        'groupe_id',
        'widget_id',
        'is_active',
        'is_obligatoire',
        'updated_by_user_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_obligatoire' => 'boolean',
    ];

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class, 'groupe_id');
    }

    public function widget(): BelongsTo
    {
        return $this->belongsTo(Widget::class, 'widget_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
