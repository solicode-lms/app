<?php

namespace Modules\Core\App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgFormation\Services\AnneeFormationService;

class ViewServiceProvider extends ServiceProvider
{
    /**
     * Cache par requête pour éviter de recalculer `$uiContext` entre `admin-v3` et `sidebar`.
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
        View::composer(['layouts.admin-v3', 'layouts.admin', 'layouts.sidebar'], function ($view): void {
            $view->with('uiContext', $this->resolveUiContext());
        });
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

        $cacheKey = ($user?->getAuthIdentifier() ?? 'guest')
            . '|' . (string) Session::getId()
            . '|' . ($activeRole ?? 'all');

        if ($this->uiContextCache['key'] === $cacheKey && $this->uiContextCache['data'] !== null) {
            return $this->uiContextCache['data'];
        }

        $anneeFormation = Session::get('user_annee_formation');
        $anneeFormationId = Session::get('annee_formation_id');

        if ($user && ($anneeFormation === null || $anneeFormationId === null)) {
            try {
                if (Schema::hasTable('annee_formations')) {
                    $currentYear = (new AnneeFormationService())->getCurrentAnneeFormation();
                    $anneeFormation = $currentYear->reference;
                    $anneeFormationId = $currentYear->id;
                    Session::put('user_annee_formation', $anneeFormation);
                    Session::put('annee_formation_id', $anneeFormationId);
                }
            } catch (\Throwable $e) {
                $anneeFormation = $anneeFormation ?? '';
            }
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
