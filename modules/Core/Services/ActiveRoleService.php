<?php

namespace Modules\Core\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Spatie\Permission\Exceptions\GuardDoesNotMatch;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * Service de gestion du rôle actif UI pour les utilisateurs multi-rôles.
 *
 * Isole uniquement l'interface (menus, widgets, filtres) sans modifier
 * les autorisations serveur réelles (`Gate`, policies, middlewares).
 */
class ActiveRoleService
{
    public const SESSION_KEY = 'active_role';
    public const PARAM_PACKAGE = 'Core';
    public const PARAM_KEY = 'active_role';

    private int $uiScopeDepth = 0;

    /**
     * Cache par requête des modèles Role (avec permissions) pour éviter les requêtes N+1.
     *
     * @var array<string, Role|null>
     */
    private array $roleModelsCache = [];

    /**
     * Retourne la liste des rôles attribués à l'utilisateur.
     *
     * @return Collection<int, Role>
     */
    public function getAvailableRoles(User $user): Collection
    {
        $user->loadMissing('roles');

        return $user->roles->values();
    }

    /**
     * Indique si l'utilisateur possède au moins 2 rôles distincts.
     */
    public function isMultiRole(User $user): bool
    {
        return $this->getAvailableRoles($user)->count() >= 2;
    }

    /**
     * Retourne le rôle actif isolé (`null` = mode "Tous mes rôles" ou utilisateur mono-rôle).
     */
    public function getActiveRole(User $user): ?string
    {
        if (!$this->isMultiRole($user)) {
            return null;
        }

        $isCurrentUser = Auth::check() && (int) Auth::id() === (int) $user->id;
        $rawActiveRole = null;

        if ($isCurrentUser && Session::exists(self::SESSION_KEY)) {
            $rawActiveRole = Session::get(self::SESSION_KEY);
        } else {
            $rawActiveRole = $this->readPersistedActiveRole($user->id);
            if ($isCurrentUser) {
                Session::put(self::SESSION_KEY, $this->normalizeRoleName($rawActiveRole));
            }
        }

        $normalized = $this->normalizeRoleName($rawActiveRole);
        if ($normalized === null) {
            return null;
        }

        $availableNames = $this->getAvailableRoles($user)->pluck('name')->all();
        if (!in_array($normalized, $availableNames, true)) {
            return null;
        }

        return $normalized;
    }

    /**
     * Définit et persiste le rôle actif de l'utilisateur (`null` / `''` / `'all'` = tous ses rôles).
     *
     * @throws AuthorizationException
     */
    public function setActiveRole(User $user, ?string $roleName): void
    {
        $normalized = $this->normalizeRoleName($roleName);

        if ($normalized !== null) {
            $availableNames = $this->getAvailableRoles($user)->pluck('name')->all();
            if (!in_array($normalized, $availableNames, true)) {
                throw new AuthorizationException("Rôle non attribué à l'utilisateur : {$normalized}");
            }
        }

        if (!$this->isMultiRole($user)) {
            $normalized = null;
        }

        if ($this->hasParametresTable()) {
            app(UserPackageParametreService::class)->setParametres(
                $user->id,
                self::PARAM_PACKAGE,
                [self::PARAM_KEY => $normalized]
            );
        }

        if (Auth::check() && (int) Auth::id() === (int) $user->id) {
            Session::put(self::SESSION_KEY, $normalized);
        }

        $this->clearCache();
    }

    /**
     * Vérifie si l'utilisateur dispose d'une permission dans son périmètre UI actif
     * sans passer par `Gate::check()` (évite toute récursion dans `Gate::before`).
     */
    public function uiCan(User $user, string $permission): bool
    {
        $activeRole = $this->getActiveRole($user);

        if ($activeRole === null) {
            if ($user->hasRole('root')) {
                return true;
            }

            return $user->checkPermissionTo($permission);
        }

        if ($activeRole === 'root') {
            return $user->hasRole('root');
        }

        $roleModel = $this->resolveRoleWithPermissions($activeRole);
        if (!$roleModel) {
            return false;
        }

        try {
            return $roleModel->hasPermissionTo($permission);
        } catch (PermissionDoesNotExist|GuardDoesNotMatch) {
            return false;
        }
    }

    /**
     * Vérifie si le rôle ciblé correspond au rôle UI actif (ou à l'un des rôles en mode "Tous").
     *
     * @param string|array<int, string> $roles
     */
    public function hasActiveUiRole(User $user, string|array $roles): bool
    {
        $targetRoles = is_array($roles) ? $roles : [$roles];
        $activeRole = $this->getActiveRole($user);

        if ($activeRole !== null) {
            return in_array($activeRole, $targetRoles, true);
        }

        return $user->hasAnyRole($targetRoles);
    }

    /**
     * Exécute un callback dans la portée de filtrage UI (`Gate::before` actif).
     */
    public function withUiScope(callable $callback): mixed
    {
        $this->uiScopeDepth++;

        try {
            return $callback();
        } finally {
            $this->uiScopeDepth = max(0, $this->uiScopeDepth - 1);
        }
    }

    /**
     * Indique si le rendu courant se trouve dans une portée UI (`withUiScope`).
     */
    public function isInUiScope(): bool
    {
        return $this->uiScopeDepth > 0;
    }

    /**
     * Retourne le libellé traduit d'un rôle.
     */
    public function getRoleLabel(string $roleName): string
    {
        $key = "PkgAutorisation::role.{$roleName}";

        return Lang::has($key)
            ? (string) __($key)
            : ucfirst(str_replace('-', ' ', $roleName));
    }

    /**
     * Réinitialise le cache mémoire des rôles chargés pour la requête courante.
     */
    public function clearCache(): void
    {
        $this->roleModelsCache = [];
    }

    protected function normalizeRoleName(mixed $roleName): ?string
    {
        if (!is_string($roleName)) {
            return null;
        }

        $trimmed = trim($roleName);
        if ($trimmed === '' || $trimmed === 'all') {
            return null;
        }

        return $trimmed;
    }

    protected function readPersistedActiveRole(int $userId): mixed
    {
        if (!$this->hasParametresTable()) {
            return null;
        }

        return app(UserPackageParametreService::class)->getParametre(
            $userId,
            self::PARAM_PACKAGE,
            self::PARAM_KEY
        );
    }

    protected function resolveRoleWithPermissions(string $roleName): ?Role
    {
        if (!array_key_exists($roleName, $this->roleModelsCache)) {
            $this->roleModelsCache[$roleName] = Role::query()
                ->with('permissions')
                ->where('name', $roleName)
                ->first();
        }

        return $this->roleModelsCache[$roleName];
    }

    protected function hasParametresTable(): bool
    {
        try {
            return Schema::hasTable('user_package_parametres');
        } catch (\Throwable) {
            return false;
        }
    }
}
