<?php

namespace Modules\PkgAutorisation\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\Base\BaseUserService;

/**
 * Service métier User — gère le CRUD V3, les filtres/stats, la réinitialisation
 * de mot de passe et l'accès temporaire Root à usage unique.
 */
class UserService extends BaseUserService
{
    public Model $model;

    protected array $index_with_relations = ['roles'];

    /**
     * Initialise les filtres V3 (filtre par rôle).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $roles = Role::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $this->fieldsFilterable[] = $this->generateManyToManyFilter(
            __('PkgAutorisation::role.plural'),
            'role_id',
            Role::class,
            'name',
            $roles
        );
    }

    /**
     * Retourne les statistiques d'en-tête (total + répartition par rôle).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getIndexStats(): array
    {
        $stats = parent::getIndexStats();

        $roleCounts = DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_type', User::class)
            ->select('roles.id', 'roles.name', DB::raw('COUNT(*) as users_count'))
            ->groupBy('roles.id', 'roles.name')
            ->orderByDesc('users_count')
            ->orderBy('roles.name')
            ->get();

        foreach ($roleCounts as $row) {
            if ((int) $row->users_count <= 0) {
                continue;
            }

            $stats[] = [
                'icon' => 'fas fa-user-shield',
                'label' => $row->name,
                'code' => 'role_' . $row->id,
                'value' => (int) $row->users_count,
                'filterField' => 'role_id',
                'filterValue' => (string) $row->id,
            ];
        }

        return $stats;
    }

    /**
     * Sérialise un utilisateur sans exposer le hash de mot de passe ni le jeton de rappel.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $data = parent::serializeItem($item);
        $data['password'] = '';
        $data['remember_token'] = null;
        $data['is_root'] = method_exists($item, 'hasRole') && $item->hasRole('root');

        return $data;
    }

    /**
     * Met à jour un utilisateur sans écraser son mot de passe s'il est vide.
     */
    public function update($idOrItem, array $data)
    {
        if (array_key_exists('password', $data) && ($data['password'] === null || $data['password'] === '')) {
            unset($data['password']);
        }

        return parent::update($idOrItem, $data);
    }

    /**
     * Met à jour partiellement un utilisateur sans écraser le mot de passe s'il est vide.
     */
    public function updateOnlyExistanteAttribute($idOrItem, array $data)
    {
        if (array_key_exists('password', $data) && ($data['password'] === null || $data['password'] === '')) {
            unset($data['password']);
        }

        return parent::updateOnlyExistanteAttribute($idOrItem, $data);
    }

    /**
     * Initialise le mot de passe de l'utilisateur à "12345678".
     */
    public function initPassword(int $userId): bool
    {
        $user = $this->find($userId);

        if (!$user) {
            return false;
        }

        $user->password = Hash::make('12345678');
        $user->must_change_password = true;

        $value = $user->save();
        $this->pushServiceMessage('info', 'Initialisation de mot de passe', 'à sa valeur initial : 12345678');

        return $value;
    }

    /**
     * Retourne l'utilisateur connecté enrichi de ses relations contextuelles.
     */
    public static function getUserContext(): ?User
    {
        static $user = null;

        $authUser = Auth::user();
        if (!$authUser) {
            return null;
        }

        if (!$user || (int) $user->id !== (int) $authUser->id) {
            $user = User::with(['formateur', 'evaluateur', 'apprenant', 'roles', 'permissions'])
                ->find($authUser->id);
        }

        return $user;
    }

    /**
     * Génère un jeton temporaire à usage unique (TTL 20 s par défaut) pour un compte non-root.
     *
     * @return array<string, mixed>
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function createImpersonationToken(User $actor, User $target, int $ttlSeconds = 20): array
    {
        if (!config('app.allow_root_impersonation', true)) {
            throw new AuthorizationException('La connexion temporaire Root est désactivée.');
        }

        if (!$actor->hasRole('root')) {
            throw new AuthorizationException('Action réservée au rôle Root.');
        }

        if ((int) $actor->id === (int) $target->id) {
            throw ValidationException::withMessages([
                'user_id' => ['Vous ne pouvez pas générer un lien temporaire pour votre propre compte.'],
            ]);
        }

        if ($target->hasRole('root')) {
            throw ValidationException::withMessages([
                'user_id' => ['Impossible de générer un lien temporaire pour un compte Root.'],
            ]);
        }

        $ttlSeconds = max(1, $ttlSeconds);
        $plainToken = Str::random(64);
        $tokenHash = hash('sha256', $plainToken);
        $expiresAt = now()->addSeconds($ttlSeconds);

        Cache::put("impersonation:{$tokenHash}", [
            'actor_id' => (int) $actor->id,
            'actor_name' => (string) $actor->name,
            'target_id' => (int) $target->id,
            'expires_at' => $expiresAt->timestamp,
        ], $expiresAt);

        Log::warning('Root impersonation link generated', [
            'actor_id' => $actor->id,
            'actor_email' => $actor->email,
            'target_id' => $target->id,
            'target_email' => $target->email,
            'ttl_seconds' => $ttlSeconds,
            'expires_at' => $expiresAt->toIso8601String(),
        ]);

        return [
            'token' => $plainToken,
            'url' => route('impersonate.consume', ['token' => $plainToken]),
            'expires_in' => $ttlSeconds,
            'expires_at' => $expiresAt->toIso8601String(),
            'target' => [
                'id' => (int) $target->id,
                'name' => (string) $target->name,
                'email' => (string) $target->email,
            ],
        ];
    }

    /**
     * Consomme atomiquement un jeton d'accès temporaire via Cache::pull().
     *
     * @return array<string, mixed>|null
     */
    public function consumeImpersonationToken(string $plainToken): ?array
    {
        if (!config('app.allow_root_impersonation', true) || trim($plainToken) === '') {
            return null;
        }

        $tokenHash = hash('sha256', $plainToken);
        $payload = Cache::pull("impersonation:{$tokenHash}");

        if (!is_array($payload) || empty($payload['target_id']) || empty($payload['actor_id'])) {
            return null;
        }

        if (isset($payload['expires_at']) && now()->timestamp > (int) $payload['expires_at']) {
            return null;
        }

        return $payload;
    }
}
