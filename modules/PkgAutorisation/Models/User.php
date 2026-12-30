<?php

namespace Modules\PkgAutorisation\Models;

use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Modules\Core\Services\SessionState;
use Modules\PkgApprenants\Models\Apprenant;
use Modules\PkgAutorisation\Models\Base\BaseUser;
use Modules\PkgEvaluateurs\Models\Evaluateur;
use Modules\PkgFormation\Models\Formateur;
use Spatie\Permission\Traits\HasRoles;

class User extends BaseUser implements
    AuthenticatableContract,
    AuthorizableContract,
    CanResetPasswordContract
{
    // Nous n'utilisons pas le système standard Laravel (Notifiable + morphMany)
    // car la table `notifications` utilise `user_id` via le module PkgNotification.
    use Authenticatable;
    use Authorizable;
    use CanResetPassword;
    use HasRoles;

    public const RESPONSABLE_FORMATION = 'responsable-formation';
    public const MEMBRE = 'membre';
    public const FORMATEUR = 'formateur';

    /**
     * Attributs masqués lors de la sérialisation.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Transtypages automatiques des attributs.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
        ];
    }

    public function formateur(): HasOne
    {
        return $this->hasOne(Formateur::class);
    }

    public function evaluateur(): HasOne
    {
        return $this->hasOne(Evaluateur::class);
    }

    public function apprenant(): HasOne
    {
        return $this->hasOne(Apprenant::class);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function getUsersContext(): array
    {
        $contextUsers = [];
        $sessionState = app(SessionState::class);
        $contextUsers['scope.global.annee_formation_id'] = $sessionState->get('annee_formation_id');

        return $contextUsers;
    }

    protected static function boot()
    {
        parent::boot();

        static::created(function (self $user) {
            $user->profile()->create();
        });
    }

    public function __toString()
    {
        return $this->email ?? '';
    }

    public function generateReference(): string
    {
        return (string) ($this->email ?? '');
    }
}
