<?php

namespace Modules\PkgAutorisation\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\Core\Services\ActiveRoleService;
use Modules\Core\Services\SysColorService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgApprenants\Services\NationaliteService;
use Modules\PkgApprenants\Services\NiveauxScolaireService;
use Modules\PkgApprenants\Services\SousGroupeService;
use Modules\PkgAutorisation\Controllers\Base\BaseUserController;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgAutorisation\Services\RoleService;
use Modules\PkgAutorisation\Services\UserService;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgFormation\Services\ModuleService;
use Modules\PkgFormation\Services\SpecialiteService;
use Modules\PkgRealisationProjets\Services\AffectationProjetService;
use Modules\PkgRealisationProjets\Services\RealisationProjetService;
use Modules\PkgRealisationTache\Services\RealisationTacheService;

/**
 * Contrôleur applicatif User — gère l'initialisation du mot de passe
 * et les liens temporaires d'assistance Root.
 */
class UserController extends BaseUserController
{
    public function __construct(
        UserService $userService,
        RoleService $roleService,
        NationaliteService $nationaliteService,
        NiveauxScolaireService $niveauxScolaireService,
        SousGroupeService $sousGroupeService,
        GroupeService $groupeService,
        SpecialiteService $specialiteService,
        UniteApprentissageService $uniteApprentissageService,
        SysColorService $sysColorService,
        RealisationTacheService $realisationTacheService,
        ModuleService $moduleService,
        AnneeFormationService $anneeFormationService,
        AffectationProjetService $affectationProjetService,
        RealisationProjetService $realisationProjetService
    ) {
        parent::__construct(
            $userService,
            $roleService,
            $nationaliteService,
            $niveauxScolaireService,
            $sousGroupeService,
            $groupeService,
            $specialiteService,
            $uniteApprentissageService,
            $sysColorService,
            $realisationTacheService,
            $moduleService,
            $anneeFormationService,
            $affectationProjetService,
            $realisationProjetService
        );

        // La consommation d'un lien temporaire est publique (sans session préalable)
        foreach ($this->middleware as &$entry) {
            $except = (array) ($entry['options']['except'] ?? []);
            $except[] = 'consumeImpersonationLink';
            $entry['options']['except'] = array_values(array_unique($except));
        }
        unset($entry);
    }

    /**
     * Expose les permissions secondaires V3 (initPassword & impersonate).
     *
     * @return array<string, bool>
     */
    protected function buildEntityPermissions(string $entitySlug): array
    {
        $permissions = parent::buildEntityPermissions($entitySlug);
        $user = Auth::user();

        $permissions['initPassword'] = (bool) ($user && ($user->hasRole('root') || $user->can("initPassword-{$entitySlug}")));
        $permissions['impersonate'] = (bool) ($user && $user->hasRole('root'));

        return $permissions;
    }

    /**
     * Réinitialise le mot de passe d'un utilisateur à sa valeur par défaut.
     *
     * @DynamicPermissionIgnore
     */
    public function initPassword(Request $request, string $id)
    {
        $authUser = Auth::user();
        if (!$authUser || (!$authUser->hasRole('root') && !$authUser->can('initPassword-user'))) {
            abort(403, 'Permissions insuffisantes pour réinitialiser le mot de passe.');
        }

        $updated = $this->userService->initPassword((int) $id);
        abort_if(!$updated, 404);

        if ($request->wantsJson() || $request->ajax()) {
            return JsonResponseHelper::success('Le mot de passe a été réinitialisé avec succès.');
        }

        return redirect()->route('users.index')->with(
            'success',
            'Le mot de passe a été réinitialisé avec succès.'
        );
    }

    /**
     * Génère un lien temporaire à usage unique (20 s) pour se connecter sur un compte non-root.
     *
     * @DynamicPermissionIgnore
     */
    public function createImpersonationLink(Request $request, string $id)
    {
        $actor = Auth::user();
        if (!$actor instanceof User || !$actor->hasRole('root')) {
            abort(403, 'Action réservée au rôle Root.');
        }

        $target = $this->userService->find((int) $id);
        abort_if(!$target, 404);

        $result = $this->userService->createImpersonationToken($actor, $target, 20);

        return response()->json([
            'success' => true,
            'message' => 'Lien temporaire généré (valide 20 secondes, usage unique).',
            'data' => $result,
        ]);
    }

    /**
     * Consomme un lien temporaire à usage unique et connecte la session sur le compte cible.
     *
     * @DynamicPermissionIgnore
     */
    public function consumeImpersonationLink(Request $request, string $token)
    {
        $payload = $this->userService->consumeImpersonationToken($token);
        if (!$payload) {
            abort(403, 'Lien temporaire invalide, expiré ou déjà utilisé.');
        }

        $target = $this->userService->find((int) $payload['target_id']);
        $actor = $this->userService->find((int) $payload['actor_id']);
        if (!$target || !$actor || !$actor->hasRole('root') || $target->hasRole('root')) {
            abort(403, 'Lien temporaire invalide.');
        }

        Auth::login($target);
        $request->session()->regenerate();
        $request->session()->put([
            'impersonated_by_id' => (int) $actor->id,
            'impersonated_by_name' => (string) $actor->name,
        ]);
        $request->session()->forget(ActiveRoleService::SESSION_KEY);
        app(ActiveRoleService::class)->clearCache();

        Log::warning('Root impersonation session started', [
            'actor_id' => $actor->id,
            'actor_email' => $actor->email,
            'target_id' => $target->id,
            'target_email' => $target->email,
            'ip' => $request->ip(),
        ]);

        return redirect('/admin');
    }
}
