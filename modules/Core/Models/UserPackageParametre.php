<?php

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\PkgAutorisation\Models\User;

/**
 * Paramètres JSON par utilisateur et par package.
 */
class UserPackageParametre extends Model
{
    protected $table = 'user_package_parametres';

    protected $fillable = [
        'user_id',
        'package',
        'parametres',
    ];

    protected $casts = [
        'parametres' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
