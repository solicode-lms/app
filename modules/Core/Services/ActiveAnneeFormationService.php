<?php

namespace Modules\Core\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use InvalidArgumentException;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Models\AnneeFormation;

/**
 * Service de gestion du contexte actif d'année de formation par utilisateur.
 *
 * Persiste le choix dans `user_package_parametres` (`package = 'Core'`, clé
 * `active_annee_formation_id`) et synchronise la session (`annee_formation_id`,
 * `user_annee_formation`), sans créer de ligne fantôme en base lors d'une lecture.
 */
class ActiveAnneeFormationService
{
    public const PARAM_PACKAGE = 'Core';
    public const PARAM_KEY = 'active_annee_formation_id';
    public const SESSION_KEY_ID = 'annee_formation_id';
    public const SESSION_KEY_REF = 'user_annee_formation';

    /**
     * Compteur réentrant de suspension du scoping système.
     */
    protected static int $scopeSuspensionDepth = 0;

    /**
     * Cache par requête des tables vérifiées.
     *
     * @var array<string, bool>
     */
    protected static array $tableExistsCache = [];

    public function __construct(
        protected ?UserPackageParametreService $userPackageParametreService = null
    ) {
        $this->userPackageParametreService ??= app(UserPackageParametreService::class);
    }

    /**
     * Retourne toutes les années de formation disponibles triées de la plus récente à la plus ancienne.
     */
    public function getAvailableAnnees(): Collection
    {
        if (!$this->hasTable('annee_formations')) {
            return collect();
        }

        return AnneeFormation::query()
            ->orderByDesc('date_debut')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Indique si l'utilisateur est autorisé à changer l'année de formation active.
     * Un apprenant (ou un utilisateur multi-rôles isolé sur le rôle apprenant) utilise
     * toujours l'année en cours du système.
     */
    public function canSwitchAnneeFormation(?User $user = null): bool
    {
        $user ??= $this->resolveAuthenticatedUser();
        if ($user === null) {
            return false;
        }

        $activeRoleService = app(ActiveRoleService::class);
        $activeRole = $activeRoleService->getActiveRole($user);
        if ($activeRole !== null) {
            return $activeRole !== Role::APPRENANT_ROLE;
        }

        $roleNames = $activeRoleService->getAvailableRoles($user)
            ->pluck('name')
            ->filter(static fn (string $name): bool => $name !== '')
            ->values();

        if ($roleNames->isEmpty()) {
            return false;
        }

        return $roleNames->contains(static fn (string $name): bool => $name !== Role::APPRENANT_ROLE);
    }

    /**
     * Retourne l'année de formation active pour l'utilisateur donné (ou connecté).
     *
     * Ordre de résolution :
     * 1. Si l'utilisateur est autorisé à changer d'année : choix enregistré en Session ou `user_package_parametres`.
     * 2. Année correspondant à la date courante (`YYYY-(YYYY+1)`, seuil 1er septembre) sans écriture en BDD.
     * 3. Dernière année existante (`date_debut DESC, id DESC`), ou `null` si la table est vide.
     */
    public function getActiveAnneeFormation(?User $user = null): ?AnneeFormation
    {
        if (!$this->hasTable('annee_formations')) {
            return null;
        }

        $user ??= $this->resolveAuthenticatedUser();
        $canSwitch = $user === null ? true : $this->canSwitchAnneeFormation($user);
        $isCurrentUserSession = $canSwitch && $this->shouldUseSessionFor($user);

        if ($canSwitch && $isCurrentUserSession) {
            $sessionId = Session::get(self::SESSION_KEY_ID);
            if (is_numeric($sessionId) && (int) $sessionId > 0) {
                $annee = AnneeFormation::query()->find((int) $sessionId);
                if ($annee !== null) {
                    return $annee;
                }
            }
        }

        if ($canSwitch && $user !== null && $this->hasTable('user_package_parametres')) {
            $storedId = $this->userPackageParametreService->getParametre(
                (int) $user->id,
                self::PARAM_PACKAGE,
                self::PARAM_KEY
            );

            if (is_numeric($storedId) && (int) $storedId > 0) {
                $annee = AnneeFormation::query()->find((int) $storedId);
                if ($annee !== null) {
                    if ($isCurrentUserSession) {
                        $this->syncSession($annee);
                    }

                    return $annee;
                }
            }
        }

        $annee = $this->findDefaultAnneeForDate(Carbon::now())
            ?? AnneeFormation::query()
                ->orderByDesc('date_debut')
                ->orderByDesc('id')
                ->first();

        if ($annee !== null && $isCurrentUserSession) {
            $this->syncSession($annee);
        }

        return $annee;
    }

    /**
     * Retourne l'identifiant de l'année active, ou `null` si le scope système est suspendu.
     */
    public static function resolveActiveId(?User $user = null): ?int
    {
        if (self::isScopeSuspended()) {
            return null;
        }

        $annee = app(self::class)->getActiveAnneeFormation($user);

        return $annee?->id ? (int) $annee->id : null;
    }

    /**
     * Change l'année de formation active de l'utilisateur et la persiste en BDD + Session.
     */
    public function setActiveAnneeFormation(User $user, int $anneeFormationId): AnneeFormation
    {
        if (!$this->hasTable('annee_formations')) {
            throw new InvalidArgumentException("La table annee_formations est introuvable.");
        }

        $annee = AnneeFormation::query()->find($anneeFormationId);
        if ($annee === null) {
            throw new InvalidArgumentException("L'année de formation #{$anneeFormationId} n'existe pas.");
        }

        if ($this->hasTable('user_package_parametres')) {
            $this->userPackageParametreService->setParametres(
                (int) $user->id,
                self::PARAM_PACKAGE,
                [self::PARAM_KEY => (int) $annee->id]
            );
        }

        if ($this->shouldUseSessionFor($user)) {
            $this->syncSession($annee);
        }

        return $annee;
    }

    /**
     * Exécute un callback en suspendant temporairement le scoping système (seeders, Konosys, réinscription).
     *
     * @template TReturn
     * @param callable(): TReturn $callback
     * @return TReturn
     */
    public static function withoutSystemContextScope(callable $callback): mixed
    {
        self::$scopeSuspensionDepth++;

        try {
            return $callback();
        } finally {
            self::$scopeSuspensionDepth = max(0, self::$scopeSuspensionDepth - 1);
        }
    }

    /**
     * Indique si le scoping système est actuellement suspendu.
     */
    public static function isScopeSuspended(): bool
    {
        return self::$scopeSuspensionDepth > 0;
    }

    /**
     * Réinitialise le cache interne du service (utile en tests).
     */
    public static function clearCache(): void
    {
        self::$tableExistsCache = [];
    }

    protected function findDefaultAnneeForDate(Carbon $date): ?AnneeFormation
    {
        $startYear = $date->month >= 9 ? $date->year : ($date->year - 1);
        $expectedReference = "{$startYear}-" . ($startYear + 1);

        $byReference = AnneeFormation::query()
            ->where('reference', $expectedReference)
            ->first();

        if ($byReference !== null) {
            return $byReference;
        }

        $today = $date->toDateString();

        return AnneeFormation::query()
            ->whereNotNull('date_debut')
            ->whereNotNull('date_fin')
            ->whereDate('date_debut', '<=', $today)
            ->whereDate('date_fin', '>=', $today)
            ->orderByDesc('date_debut')
            ->orderByDesc('id')
            ->first();
    }

    protected function syncSession(AnneeFormation $annee): void
    {
        Session::put(self::SESSION_KEY_ID, (int) $annee->id);
        Session::put(self::SESSION_KEY_REF, (string) ($annee->reference ?: $annee->titre ?: $annee->id));
    }

    protected function shouldUseSessionFor(?User $user): bool
    {
        if ($user === null) {
            return true;
        }

        $authUser = $this->resolveAuthenticatedUser();
        if ($authUser === null) {
            return false;
        }

        return (int) $authUser->id === (int) $user->id;
    }

    protected function resolveAuthenticatedUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    protected function hasTable(string $table): bool
    {
        if (!array_key_exists($table, self::$tableExistsCache)) {
            self::$tableExistsCache[$table] = Schema::hasTable($table);
        }

        return self::$tableExistsCache[$table];
    }
}
