<?php

namespace Modules\Core\App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Modules\Core\Services\ActiveAnneeFormationService;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\TopMenuShortcutService;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Services\AnneeFormationService;

class ViewServiceProvider extends ServiceProvider
{
    /**
     * Cache par requête pour éviter de recalculer `$uiContext` entre `admin-tw` et `sidebar`.
     *
     * @var array{key: string|null, data: array<string, mixed>|null}
     */
    protected array $uiContextCache = ['key' => null, 'data' => null];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('layouts.admin-tw', function ($view): void {
            $view->with('uiContext', $this->resolveUiContext());
        });

        View::composer('layouts.tw._topbar', function ($view): void {
            if (!$view->offsetExists('topbarTopMenuItems')) {
                $view->with('topbarTopMenuItems', $this->resolveTopbarTopMenuItems());
            }

            if (!$view->offsetExists('topbarAnneesFormation')) {
                $activeAnneeService = app(ActiveAnneeFormationService::class);
                $view->with('topbarAnneesFormation', $activeAnneeService->getAvailableAnnees());
                $view->with('topbarActiveAnneeFormation', $activeAnneeService->getActiveAnneeFormation());
                $view->with('topbarCanSwitchAnneeFormation', $activeAnneeService->canSwitchAnneeFormation());
            }
        });
    }

    /**
     * Résout les raccourcis dynamiques les plus consultés pour `layouts.tw._topbar`
     * dans la portée UI de `ActiveRoleService`.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function resolveTopbarTopMenuItems(): array
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return [];
        }

        $activeRoleService = app(ActiveRoleService::class);

        return $activeRoleService->withUiScope(
            static fn () => app(TopMenuShortcutService::class)->getTopItemsForUser($user)
        );
    }

    /**
     * Construit le contexte utilisateur minimal pour les layouts V3 et `Alpine.store('context')`
     * à partir d'Auth et de la session Laravel standard (sans ContextState ni SessionState).
     *
     * @return array<string, mixed>
     */
    protected function resolveUiContext(): array
    {
        $user = Auth::user();
        $activeRoleService = app(ActiveRoleService::class);
        $activeRole = $user instanceof User ? $activeRoleService->getActiveRole($user) : null;
        $isMultiRole = $user instanceof User ? $activeRoleService->isMultiRole($user) : false;
        $activeYear = null;
        if ($user instanceof User) {
            try {
                $activeYear = app(ActiveAnneeFormationService::class)->getActiveAnneeFormation($user);
            } catch (\Throwable $e) {
                $activeYear = null;
            }
        }

        $cacheKey = ($user?->getAuthIdentifier() ?? 'guest')
            . '|' . (string) Session::getId()
            . '|' . ($activeRole ?? 'all')
            . '|' . ($activeYear?->id ?? 'none');

        if ($this->uiContextCache['key'] === $cacheKey && $this->uiContextCache['data'] !== null) {
            return $this->uiContextCache['data'];
        }

        $anneeFormation = Session::get('user_annee_formation');
        $anneeFormationId = Session::get('annee_formation_id');

        if ($activeYear !== null) {
            $anneeFormation = (string) ($activeYear->reference ?: $activeYear->titre ?: '');
            $anneeFormationId = (int) $activeYear->id;
        }

        if ($user) {
            $user->loadMissing(['roles', 'formateur', 'evaluateur', 'apprenant']);
        }

        $data = [
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'user_role' => $activeRole ?? $user?->roles?->first()?->name,
            'active_role' => $activeRole,
            'is_multi_role' => $isMultiRole,
            'annee_formation' => (string) ($anneeFormation ?? ''),
            'annee_formation_id' => $anneeFormationId ? (int) $anneeFormationId : null,
            'formateur_id' => $user?->formateur?->id,
            'apprenant_id' => $user?->apprenant?->id,
            'evaluateur_id' => $user?->evaluateur?->id,
        ];

        $this->uiContextCache = ['key' => $cacheKey, 'data' => $data];

        return $data;
    }
}
