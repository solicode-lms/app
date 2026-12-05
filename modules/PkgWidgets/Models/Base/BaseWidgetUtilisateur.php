<?php
// Gapp v3

namespace Modules\PkgWidgets\Models\Base;

use App\Traits\HasDynamicContext;
use App\Traits\OwnedByUser;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Models\BaseModel;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgWidgets\Models\Widget;

/**
 * Classe de base générée par Gapp pour l'entité WidgetUtilisateur.
 *
 * @gapp-version V3
 */
class BaseWidgetUtilisateur extends BaseModel
{
    use HasFactory, HasDynamicContext, OwnedByUser;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->isOwnedByUser = true;
        $this->ownerRelationPath = 'user';
    }

    protected $fillable = [
        'ordre',
        'user_id',
        'widget_id',
        'titre',
        'sous_titre',
        'visible',
    ];

    protected $casts = [
        'visible' => 'boolean',
        'ordre' => 'integer',
    ];

    public $manyToOne = [
        'user' => [
            'model' => 'Modules\\PkgAutorisation\\Models\\User',
            'relation' => 'user',
            'foreign_key' => 'user_id',
        ],
        'widget' => [
            'model' => 'Modules\\PkgWidgets\\Models\\Widget',
            'relation' => 'widget',
            'foreign_key' => 'widget_id',
        ],
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function widget(): BelongsTo
    {
        return $this->belongsTo(Widget::class, 'widget_id', 'id');
    }

    public function __toString()
    {
        return $this->titre ?? ($this->widget?->name ?? '');
    }
}
